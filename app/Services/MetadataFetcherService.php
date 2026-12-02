<?php

namespace App\Services;

use App\Models\Song;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MetadataFetcherService
{
    /**
     * Fetch album cover art URL from iTunes Search API and cache it locally.
     */
    public function fetchCoverUrl(string $title, string $artist, ?string $slug = null): ?string
    {
        try {
            $response = Http::timeout(5)->get('https://itunes.apple.com/search', [
                'term' => trim("{$artist} {$title}"),
                'entity' => 'song',
                'limit' => 1,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $artwork = $response->json('results.0.artworkUrl100');
            if (! is_string($artwork) || $artwork === '') {
                return null;
            }

            $highResUrl = str_replace('100x100bb', '600x600bb', $artwork);

            return $this->cacheCoverLocally($highResUrl, $slug ?? Str::slug("{$artist}-{$title}")) ?? $highResUrl;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Download an external cover image into public storage to prevent CORS/hotlink failures.
     */
    public function cacheCoverLocally(string $url, string $slug): ?string
    {
        try {
            $imgResponse = Http::timeout(6)->get($url);
            if (! $imgResponse->successful() || strlen($imgResponse->body()) < 500) {
                return null;
            }

            $path = "covers/{$slug}.jpg";
            Storage::disk('public')->put($path, $imgResponse->body());

            return asset('storage/'.$path);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Fetch synchronized LRC lyrics from LRCLIB (/api/get + /api/search) with Lyrics.ovh fallback.
     */
    public function fetchLrcLyrics(string $title, string $artist): ?string
    {
        $cleanTitle = trim((string) preg_replace('/\s*[\(\[].*?[\)\]]|\s*-\s*(remaster|single|live|feat\.|ft\.).*/i', '', $title));
        $cleanArtist = trim((string) preg_replace('/\s*(feat\.|ft\.|&|,).*/i', '', $artist));

        foreach ([[$title, $artist], [$cleanTitle, $cleanArtist]] as [$t, $a]) {
            if ($t === '' || $a === '') {
                continue;
            }

            try {
                $response = Http::timeout(6)->get('https://lrclib.net/api/get', [
                    'track_name' => $t,
                    'artist_name' => $a,
                ]);

                if ($response->successful()) {
                    $synced = $response->json('syncedLyrics');
                    if (is_string($synced) && trim($synced) !== '') {
                        return $synced;
                    }
                    $plain = $response->json('plainLyrics');
                    if (is_string($plain) && trim($plain) !== '') {
                        return $plain;
                    }
                }
            } catch (Throwable) {
                // Continue to search fallback
            }
        }

        // Fallback 1: LRCLIB fuzzy search (/api/search)
        try {
            $search = Http::timeout(6)->get('https://lrclib.net/api/search', [
                'q' => trim("{$cleanArtist} {$cleanTitle}"),
            ]);

            if ($search->successful() && is_array($search->json())) {
                foreach ($search->json() as $item) {
                    if (! empty($item['syncedLyrics'])) {
                        return (string) $item['syncedLyrics'];
                    }
                }
                foreach ($search->json() as $item) {
                    if (! empty($item['plainLyrics'])) {
                        return (string) $item['plainLyrics'];
                    }
                }
            }
        } catch (Throwable) {
            // Continue to lyrics.ovh fallback
        }

        // Fallback 2: GDStudio Netease LRC lyrics
        try {
            $gdSearch = Http::timeout(5)->get('https://music-api.gdstudio.xyz/api.php', [
                'types' => 'search',
                'source' => 'netease',
                'name' => trim("{$cleanArtist} {$cleanTitle}"),
                'count' => 1,
                'pages' => 1,
            ]);

            $lyricId = (string) ($gdSearch->json('0.lyric_id') ?? $gdSearch->json('0.id') ?? '');
            if ($lyricId !== '') {
                $gdLyric = Http::timeout(5)->get('https://music-api.gdstudio.xyz/api.php', [
                    'types' => 'lyric',
                    'source' => 'netease',
                    'id' => $lyricId,
                ]);
                $lyricText = $gdLyric->json('lyric');
                if (is_string($lyricText) && trim($lyricText) !== '') {
                    return $lyricText;
                }
            }
        } catch (Throwable) {
            // Continue to lyrics.ovh fallback
        }

        // Fallback 3: Lyrics.ovh full plain lyrics
        try {
            $ovh = Http::timeout(6)->get('https://api.lyrics.ovh/v1/'.rawurlencode($cleanArtist).'/'.rawurlencode($cleanTitle));
            if ($ovh->successful()) {
                $lyrics = $ovh->json('lyrics');
                if (is_string($lyrics) && trim($lyrics) !== '') {
                    return trim($lyrics);
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Enrich a song with missing cover art or LRC lyrics and persist updates.
     */
    public function enrichSong(Song $song): Song
    {
        $dirty = false;

        if (empty($song->cover_url)) {
            $cover = $this->fetchCoverUrl($song->title, $song->artist_name, $song->slug);
            if ($cover !== null) {
                $song->cover_url = $cover;
                $dirty = true;
            }
        }

        if (empty($song->lrc_lyrics)) {
            $lyrics = $this->fetchLrcLyrics($song->title, $song->artist_name);
            if ($lyrics !== null) {
                $song->lrc_lyrics = $lyrics;
                $dirty = true;
            }
        }

        if ($dirty) {
            $song->save();
        }

        return $song;
    }
}
