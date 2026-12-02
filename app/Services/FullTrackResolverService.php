<?php

namespace App\Services;

use App\Models\Song;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FullTrackResolverService
{
    /**
     * Resolve a playable audio source for the given song.
     *
     * @return array{type: 'local'|'remote'|'none', path?: string, url?: string, mime?: string, source?: string}
     */
    public function resolve(Song $song): array
    {
        // Layer 1: Local file in public/ or storage/app/public/songs/
        $local = $this->findLocalFile($song);
        if ($local !== null) {
            return $local;
        }

        // Layer 2: yt-dlp direct full-track download to local cache (served via HTTP 206 Byte-Range)
        if ($this->isYtDlpAvailable()) {
            $cachedLocal = $this->downloadViaYtDlp($song);
            if ($cachedLocal !== null) {
                return $cachedLocal;
            }
        } else {
            Cache::remember('dysa:ytdlp:missing_logged', now()->addHour(), function (): bool {
                Log::info('DYSA FullTrackResolver: yt-dlp.exe belum terdeteksi di PATH Laragon/system; menggunakan stream fallback yang valid via proxy.');

                return true;
            });
        }

        // Layer 3: Existing remote URL on song (if valid HTTP URL)
        if (is_string($song->file_path) && str_starts_with($song->file_path, 'http')) {
            return [
                'type' => 'remote',
                'url' => $song->file_path,
                'source' => 'remote-stored',
            ];
        }

        // Layer 4: On-the-fly iTunes official stream fallback so track always plays
        $itunesUrl = $this->resolveViaItunes($song);
        if ($itunesUrl !== null) {
            return [
                'type' => 'remote',
                'url' => $itunesUrl,
                'source' => 'itunes-fallback',
            ];
        }

        return ['type' => 'none'];
    }

    /**
     * Layer 1: Check public/, public/songs/, and storage/app/public/songs/ for local audio files.
     *
     * @return array{type: 'local', path: string, mime: string, source: string}|null
     */
    public function findLocalFile(Song $song): ?array
    {
        $filePath = (string) ($song->file_path ?? '');
        if ($filePath !== '' && ! str_starts_with($filePath, 'http') && ! str_starts_with($filePath, 'pending://')) {
            $cleanPath = ltrim(str_replace('storage/', '', $filePath), '/');
            $candidates = [
                public_path($filePath),
                public_path("songs/{$cleanPath}"),
                Storage::disk('public')->path($cleanPath),
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return [
                        'type' => 'local',
                        'path' => $candidate,
                        'mime' => $this->guessMime($candidate),
                        'source' => 'local-file',
                    ];
                }
            }
        }

        foreach (['webm', 'm4a', 'mp3', 'ogg'] as $ext) {
            $relative = "songs/{$song->slug}.{$ext}";
            if (Storage::disk('public')->exists($relative)) {
                $fullPath = Storage::disk('public')->path($relative);

                return [
                    'type' => 'local',
                    'path' => $fullPath,
                    'mime' => $this->guessMime($fullPath),
                    'source' => 'local-cache',
                ];
            }
        }

        return null;
    }

    public function getYtDlpBinary(): ?string
    {
        return Cache::remember('dysa:ytdlp:binary', now()->addMinutes(5), function (): ?string {
            $candidates = [
                storage_path('bin/yt-dlp.exe'),
                storage_path('bin/yt-dlp'),
                'C:\\laragon\\bin\\yt-dlp\\yt-dlp.exe',
                'yt-dlp',
            ];

            foreach ($candidates as $bin) {
                try {
                    if ($bin !== 'yt-dlp' && ! is_file($bin)) {
                        continue;
                    }
                    $result = Process::timeout(5)->run([$bin, '--version']);
                    if ($result->successful()) {
                        return $bin;
                    }
                } catch (Throwable) {
                    continue;
                }
            }

            return null;
        });
    }

    public function isYtDlpAvailable(): bool
    {
        return $this->getYtDlpBinary() !== null;
    }

    /**
     * @return array{type: 'local', path: string, mime: string, source: string}|null
     */
    private function downloadViaYtDlp(Song $song): ?array
    {
        $bin = $this->getYtDlpBinary();
        if ($bin === null) {
            return null;
        }

        try {
            Storage::disk('public')->makeDirectory('songs');
            $outputTemplate = Storage::disk('public')->path("songs/{$song->slug}.%(ext)s");
            $query = trim("{$song->artist_name} - {$song->title} official audio");

            $result = Process::timeout(35)->run([
                $bin,
                '-f',
                'bestaudio[ext=webm]/bestaudio[ext=m4a]/bestaudio',
                '--no-playlist',
                '--no-part',
                '-o',
                $outputTemplate,
                "ytsearch1:{$query}",
            ]);

            if (! $result->successful()) {
                return null;
            }

            return $this->findLocalFile($song);
        } catch (Throwable) {
            return null;
        }
    }

    private function resolveViaItunes(Song $song): ?string
    {
        try {
            $response = Http::timeout(6)->get('https://itunes.apple.com/search', [
                'term' => trim("{$song->artist_name} {$song->title}"),
                'entity' => 'song',
                'limit' => 1,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $previewUrl = $response->json('results.0.previewUrl');
            if (is_string($previewUrl) && str_starts_with($previewUrl, 'http')) {
                $song->file_path = $previewUrl;
                $song->save();

                return $previewUrl;
            }

            return null;
        } catch (Throwable) {
            return null;
        }
    }

    private function guessMime(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'm4a', 'mp4' => 'audio/mp4',
            'ogg' => 'audio/ogg',
            'webm' => 'audio/webm',
            'wav' => 'audio/wav',
            default => 'audio/mpeg',
        };
    }
}
