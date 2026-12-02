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
     * Resolve a playable full-track audio source for the given song.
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

        // Layer 2: yt-dlp direct full-track stream + background local caching
        if ($this->isYtDlpAvailable()) {
            $ytUrl = $this->resolveViaYtDlp($song);
            if ($ytUrl !== null) {
                $this->cacheInBackground($song);

                return [
                    'type' => 'remote',
                    'url' => $ytUrl,
                    'source' => 'yt-dlp',
                ];
            }
        } else {
            Cache::remember('dysa:ytdlp:missing_logged', now()->addHour(), function (): bool {
                Log::info('DYSA FullTrackResolver: yt-dlp.exe belum terdeteksi di PATH Laragon/system. Letakkan yt-dlp.exe di PATH untuk full-track YouTube resolver; menggunakan fallback Audius Public API.');

                return true;
            });
        }

        // Layer 3: Audius Public API full-track stream fallback
        if (is_string($song->file_path) && str_contains($song->file_path, 'audius.co')) {
            return [
                'type' => 'remote',
                'url' => $song->file_path,
                'source' => 'audius',
            ];
        }

        $audiusTrack = $this->resolveViaAudius($song);
        if ($audiusTrack !== null) {
            return [
                'type' => 'remote',
                'url' => $audiusTrack['url'],
                'source' => 'audius',
            ];
        }

        return ['type' => 'none'];
    }

    /**
     * Layer 1: Check public/ and storage/app/public/songs/ for cached full-track audio.
     *
     * @return array{type: 'local', path: string, mime: string, source: string}|null
     */
    public function findLocalFile(Song $song): ?array
    {
        $filePath = (string) ($song->file_path ?? '');
        if ($filePath !== '' && ! str_starts_with($filePath, 'http')) {
            $publicFullPath = public_path($filePath);
            if (is_file($publicFullPath)) {
                return [
                    'type' => 'local',
                    'path' => $publicFullPath,
                    'mime' => $this->guessMime($publicFullPath),
                    'source' => 'local-public',
                ];
            }
        }

        foreach (['m4a', 'mp3', 'webm', 'ogg'] as $ext) {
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

    public function isYtDlpAvailable(): bool
    {
        return Cache::remember('dysa:ytdlp:available', now()->addMinutes(5), function (): bool {
            try {
                $result = Process::timeout(4)->run(['yt-dlp', '--version']);

                return $result->successful();
            } catch (Throwable) {
                return false;
            }
        });
    }

    private function resolveViaYtDlp(Song $song): ?string
    {
        $cacheKey = "dysa:ytdlp:url:{$song->id}";
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $query = trim("{$song->artist_name} - {$song->title} official audio");
            $result = Process::timeout(15)->run([
                'yt-dlp',
                '-f',
                'bestaudio[ext=m4a]/bestaudio',
                '--no-playlist',
                '--get-url',
                "ytsearch1:{$query}",
            ]);

            if (! $result->successful()) {
                return null;
            }

            $url = trim(strtok($result->output(), "\r\n") ?: '');
            if (str_starts_with($url, 'http')) {
                Cache::put($cacheKey, $url, now()->addMinutes(20));

                return $url;
            }

            return null;
        } catch (Throwable) {
            return null;
        }
    }

    private function cacheInBackground(Song $song): void
    {
        $lockKey = "dysa:ytdlp:caching:{$song->slug}";
        if (Cache::has($lockKey)) {
            return;
        }
        Cache::put($lockKey, true, now()->addMinutes(5));

        try {
            Storage::disk('public')->makeDirectory('songs');
            $targetPath = Storage::disk('public')->path("songs/{$song->slug}.m4a");
            $query = trim("{$song->artist_name} - {$song->title} official audio");

            Process::start([
                'yt-dlp',
                '-f',
                'bestaudio[ext=m4a]/bestaudio',
                '--no-playlist',
                '-o',
                $targetPath,
                "ytsearch1:{$query}",
            ]);
        } catch (Throwable) {
            // Non-fatal: direct stream still plays.
        }
    }

    /**
     * @return array{url: string, duration: int}|null
     */
    private function resolveViaAudius(Song $song): ?array
    {
        try {
            $queries = [
                trim("{$song->artist_name} {$song->title}"),
                trim($song->title),
            ];

            foreach ($queries as $q) {
                if ($q === '') {
                    continue;
                }

                $response = Http::timeout(6)->get('https://discoveryprovider.audius.co/v1/tracks/search', [
                    'query' => $q,
                    'limit' => 3,
                    'app_name' => 'DYSA',
                ]);

                if (! $response->successful()) {
                    continue;
                }

                $first = $response->json('data.0');
                $id = (string) ($first['id'] ?? '');
                if ($id === '') {
                    continue;
                }

                $streamUrl = "https://discoveryprovider.audius.co/v1/tracks/{$id}/stream?app_name=DYSA";
                $duration = max(30, (int) ($first['duration'] ?? $song->duration ?? 180));

                $song->file_path = $streamUrl;
                if ($song->duration <= 35 && $duration > 35) {
                    $song->duration = $duration;
                }
                $song->save();

                return ['url' => $streamUrl, 'duration' => $duration];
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
