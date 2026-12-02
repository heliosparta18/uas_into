<?php

namespace App\Services;

use App\Models\Song;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FullTrackResolverService
{
    private const GDSTUDIO_API = 'https://music-api.gdstudio.xyz/api.php';

    /**
     * Resolve a playable full-track audio source for the given song (zero yt-dlp).
     *
     * @return array{type: 'local'|'remote'|'none', path?: string, url?: string, mime?: string, source?: string}
     */
    public function resolve(Song $song): array
    {
        // Layer 1: Local file in public/, public/songs/, or storage/app/public/songs/
        $local = $this->findLocalFile($song);
        if ($local !== null) {
            return $local;
        }

        // Layer 2: Open-source full-track MP3 resolver via GDStudio (Netease / Kuwo)
        $openStream = $this->resolveViaGdStudio($song);
        if ($openStream !== null) {
            return [
                'type' => 'remote',
                'url' => $openStream,
                'source' => 'gdstudio-full',
            ];
        }

        // Layer 3: Existing stored HTTP URL on song
        if (is_string($song->file_path) && str_starts_with($song->file_path, 'http')) {
            return [
                'type' => 'remote',
                'url' => $song->file_path,
                'source' => 'remote-stored',
            ];
        }

        // Layer 4: On-the-fly iTunes fallback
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

        foreach (['mp3', 'm4a', 'webm', 'ogg'] as $ext) {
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

    private function resolveViaGdStudio(Song $song): ?string
    {
        $cacheKey = "dysa:gdstudio:url:{$song->id}";
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $cleanTitle = trim((string) preg_replace('/\s*[\(\[].*?[\)\]]|\s*-\s*(remaster|single|live|feat\.|ft\.).*/i', '', $song->title));
        $cleanArtist = trim((string) preg_replace('/\s*(feat\.|ft\.|&|,).*/i', '', $song->artist_name));
        $query = trim("{$cleanArtist} {$cleanTitle}");

        foreach (['netease', 'kuwo'] as $source) {
            try {
                $search = Http::timeout(6)->get(self::GDSTUDIO_API, [
                    'types' => 'search',
                    'source' => $source,
                    'name' => $query,
                    'count' => 3,
                    'pages' => 1,
                ]);

                if (! $search->successful() || ! is_array($search->json())) {
                    continue;
                }

                foreach ($search->json() as $item) {
                    $trackId = (string) ($item['url_id'] ?? $item['id'] ?? '');
                    if ($trackId === '') {
                        continue;
                    }

                    foreach ([320, 192, 128] as $br) {
                        $urlRes = Http::timeout(6)->get(self::GDSTUDIO_API, [
                            'types' => 'url',
                            'source' => $source,
                            'id' => $trackId,
                            'br' => $br,
                        ]);

                        $mp3Url = $urlRes->json('url');
                        $size = (int) ($urlRes->json('size') ?? 0);
                        if (is_string($mp3Url) && str_starts_with($mp3Url, 'http') && ($size === 0 || $size > 900000)) {
                            Cache::put($cacheKey, $mp3Url, now()->addMinutes(15));

                            if (empty($song->lrc_lyrics)) {
                                $this->tryFillLyricsFromGdStudio($song, $source, (string) ($item['lyric_id'] ?? $trackId));
                            }

                            return $mp3Url;
                        }
                    }
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function tryFillLyricsFromGdStudio(Song $song, string $source, string $lyricId): void
    {
        if ($lyricId === '') {
            return;
        }

        try {
            $res = Http::timeout(5)->get(self::GDSTUDIO_API, [
                'types' => 'lyric',
                'source' => $source,
                'id' => $lyricId,
            ]);

            $lyric = $res->json('lyric');
            if (is_string($lyric) && trim($lyric) !== '') {
                $song->lrc_lyrics = $lyric;
                $song->save();
            }
        } catch (Throwable) {
            // Non-fatal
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
