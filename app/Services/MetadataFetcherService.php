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
     * Fetch album cover art URL from iTunes Search API (strict artist match) and cache it locally.
     */
    public function fetchCoverUrl(string $title, string $artist, ?string $slug = null): ?string
    {
        $cleanTitle = trim((string) preg_replace('/\s*[\(\[].*?[\)\]]|\s*-\s*(remaster|single|live|feat\.|ft\.).*/i', '', $title));
        $primaryArtist = trim((string) preg_replace('/\s*(feat\.|ft\.|&|,).*/i', '', $artist));

        try {
            $response = Http::timeout(6)->get('https://itunes.apple.com/search', [
                'term' => trim("{$primaryArtist} {$cleanTitle}"),
                'entity' => 'song',
                'limit' => 10,
            ]);

            if ($response->successful() && is_array($response->json('results'))) {
                $matchedArtwork = null;
                foreach ($response->json('results') as $item) {
                    $itemArtist = strtolower((string) ($item['artistName'] ?? ''));
                    $itemTitle = strtolower((string) ($item['trackName'] ?? ''));
                    if ($primaryArtist !== '' && ! str_contains($itemArtist, strtolower($primaryArtist))) {
                        continue;
                    }
                    $artwork = (string) ($item['artworkUrl100'] ?? '');
                    if ($artwork === '') {
                        continue;
                    }
                    if ($cleanTitle !== '' && str_contains($itemTitle, strtolower($cleanTitle))) {
                        $matchedArtwork = $artwork;
                        break;
                    }
                    $matchedArtwork ??= $artwork;
                }

                if ($matchedArtwork !== null) {
                    $highResUrl = str_replace('100x100bb', '600x600bb', $matchedArtwork);

                    return $this->cacheCoverLocally($highResUrl, $slug ?? Str::slug("{$artist}-{$title}")) ?? $highResUrl;
                }
            }
        } catch (Throwable) {
            // Fall through to Deezer
        }

        try {
            $deezer = Http::timeout(6)->get('https://api.deezer.com/search', [
                'q' => trim("artist:\"{$primaryArtist}\" track:\"{$cleanTitle}\""),
                'limit' => 5,
            ]);
            if ($deezer->successful() && is_array($deezer->json('data'))) {
                foreach ($deezer->json('data') as $item) {
                    $itemArtist = strtolower((string) ($item['artist']['name'] ?? ''));
                    if ($primaryArtist !== '' && ! str_contains($itemArtist, strtolower($primaryArtist))) {
                        continue;
                    }
                    $cover = $item['album']['cover_xl'] ?? $item['album']['cover_big'] ?? null;
                    if (is_string($cover) && $cover !== '') {
                        return $this->cacheCoverLocally($cover, $slug ?? Str::slug("{$artist}-{$title}")) ?? $cover;
                    }
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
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

            return asset('storage/'.$path).'?v='.time();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Search LRCLIB candidates with album and duration metadata.
     *
     * @return list<array{id: int|string|null, track_name: string, artist_name: string, album_name: string, duration: float, synced_lyrics: string}>
     */
    public function searchLrcCandidates(string $title, string $artist): array
    {
        $cleanTitle = trim((string) preg_replace('/\s*[\(\[].*?[\)\]]|\s*-\s*(remaster|single|live|feat\.|ft\.).*/i', '', $title));
        $cleanArtist = trim((string) preg_replace('/\s*(feat\.|ft\.|&|,).*/i', '', $artist));

        $endpoints = [
            ['track_name' => $cleanTitle, 'artist_name' => $cleanArtist],
            ['q' => trim("{$cleanArtist} {$cleanTitle}")],
        ];

        $candidates = [];
        $seenIds = [];

        foreach ($endpoints as $params) {
            try {
                $response = Http::timeout(6)->get('https://lrclib.net/api/search', $params);
                if (! $response->successful() || ! is_array($response->json())) {
                    continue;
                }

                foreach ($response->json() as $item) {
                    $synced = trim((string) ($item['syncedLyrics'] ?? ''));
                    if ($synced === '') {
                        continue;
                    }
                    $candArtist = strtolower((string) ($item['artistName'] ?? ''));
                    if ($cleanArtist !== '' && ! str_contains($candArtist, strtolower($cleanArtist))) {
                        continue;
                    }
                    if (! $this->containsCjk($title.' '.$artist) && $this->containsCjk($synced)) {
                        continue;
                    }
                    $cid = (string) ($item['id'] ?? md5($synced));
                    if (isset($seenIds[$cid])) {
                        continue;
                    }
                    $seenIds[$cid] = true;

                    $candidates[] = [
                        'id' => $item['id'] ?? null,
                        'track_name' => (string) ($item['trackName'] ?? $cleanTitle),
                        'artist_name' => (string) ($item['artistName'] ?? $cleanArtist),
                        'album_name' => (string) ($item['albumName'] ?? 'Single'),
                        'duration' => (float) ($item['duration'] ?? 0),
                        'synced_lyrics' => $synced,
                    ];
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $candidates;
    }

    /**
     * Pick the LRCLIB candidate whose duration best matches the actual audio duration.
     *
     * @return array{lrc_lyrics: string, lrc_duration: float, auto_offset: float, album_name: string}|null
     */
    public function fetchBestLrcCandidate(string $title, string $artist, ?float $actualAudioDuration = null): ?array
    {
        $candidates = $this->searchLrcCandidates($title, $artist);
        if ($candidates === []) {
            return null;
        }

        $best = $candidates[0];
        if ($actualAudioDuration !== null && $actualAudioDuration > 10) {
            $bestDiff = INF;
            foreach ($candidates as $cand) {
                $candDur = $cand['duration'] > 0 ? $cand['duration'] : $actualAudioDuration;
                $diff = abs($candDur - $actualAudioDuration);
                if ($diff < $bestDiff) {
                    $bestDiff = $diff;
                    $best = $cand;
                }
            }
        }

        $autoOffset = 0.0;
        if ($actualAudioDuration !== null && $actualAudioDuration > 10 && $best['duration'] > 10) {
            $diff = round($best['duration'] - $actualAudioDuration, 1);
            if (abs($diff) >= 0.5 && abs($diff) <= 15.0) {
                $autoOffset = $diff;
            }
        }

        return [
            'lrc_lyrics' => $best['synced_lyrics'],
            'lrc_duration' => $best['duration'],
            'auto_offset' => $autoOffset,
            'album_name' => $best['album_name'],
        ];
    }

    /**
     * Fetch synchronized LRC lyrics from LRCLIB (duration-matched) with GDStudio & Lyrics.ovh fallbacks.
     */
    public function fetchLrcLyrics(string $title, string $artist, ?float $actualAudioDuration = null): ?string
    {
        $best = $this->fetchBestLrcCandidate($title, $artist, $actualAudioDuration);
        if ($best !== null) {
            return $best['lrc_lyrics'];
        }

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
                // Continue to next fallback
            }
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
            $gdArtist = strtolower(implode(' ', (array) ($gdSearch->json('0.artist') ?? [])));
            if ($lyricId !== '' && ($cleanArtist === '' || str_contains($gdArtist, strtolower($cleanArtist)))) {
                $gdLyric = Http::timeout(5)->get('https://music-api.gdstudio.xyz/api.php', [
                    'types' => 'lyric',
                    'source' => 'netease',
                    'id' => $lyricId,
                ]);
                $lyricText = $gdLyric->json('lyric');
                if (is_string($lyricText) && trim($lyricText) !== ''
                    && ($this->containsCjk($title.' '.$artist) || ! $this->containsCjk($lyricText))) {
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

    public function containsCjk(string $text): bool
    {
        return preg_match('/[\x{4E00}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u', $text) === 1;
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
            $actualDuration = $song->duration > 0 ? (float) $song->duration : null;
            $best = $this->fetchBestLrcCandidate($song->title, $song->artist_name, $actualDuration);
            if ($best !== null) {
                $song->lrc_lyrics = $best['lrc_lyrics'];
                if ((float) ($song->lyrics_offset ?? 0) === 0.0 && $best['auto_offset'] !== 0.0) {
                    $song->lyrics_offset = $best['auto_offset'];
                }
                $dirty = true;
            } else {
                $lyrics = $this->fetchLrcLyrics($song->title, $song->artist_name, $actualDuration);
                if ($lyrics !== null) {
                    $song->lrc_lyrics = $lyrics;
                    $dirty = true;
                }
            }
        }

        if ($dirty) {
            $song->save();
        }

        return $song;
    }
}
