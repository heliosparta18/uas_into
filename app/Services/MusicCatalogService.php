<?php

namespace App\Services;

use App\Models\Artist;
use App\Models\Song;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MusicCatalogService
{
    public function __construct(
        private readonly MetadataFetcherService $metadataFetcher,
    ) {}

    /**
     * Fetch trending full-length tracks from Audius Public API.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrending(int $limit = 20): array
    {
        return Cache::remember("dysa:audius:trending:{$limit}", now()->addMinutes(15), function () use ($limit): array {
            try {
                $response = Http::timeout(8)->get('https://discoveryprovider.audius.co/v1/tracks/trending', [
                    'limit' => $limit,
                    'app_name' => 'DYSA',
                ]);

                if (! $response->successful()) {
                    return [];
                }

                $items = $response->json('data');
                if (! is_array($items)) {
                    return [];
                }

                $tracks = [];
                foreach ($items as $item) {
                    $mapped = $this->mapAudiusTrack($item);
                    if ($mapped !== null) {
                        $tracks[] = $mapped;
                    }
                }

                return $tracks;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * Search online streaming tracks across Audius (full-track) and iTunes (commercial catalog).
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, int $audiusLimit = 10, int $itunesLimit = 15): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'dysa:catalog:search:'.md5(strtolower($query).":{$audiusLimit}:{$itunesLimit}");

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($query, $audiusLimit, $itunesLimit): array {
            $results = [];
            $seen = [];

            foreach ($this->searchAudius($query, $audiusLimit) as $track) {
                $key = strtolower($track['title'].'|'.$track['artist_name']);
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $results[] = $track;
                }
            }

            foreach ($this->searchItunes($query, $itunesLimit) as $track) {
                $key = strtolower($track['title'].'|'.$track['artist_name']);
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $results[] = $track;
                }
            }

            return $results;
        });
    }

    /**
     * Search Audius Public API for full-track streams.
     *
     * @return list<array<string, mixed>>
     */
    public function searchAudius(string $query, int $limit = 10): array
    {
        try {
            $response = Http::timeout(6)->get('https://discoveryprovider.audius.co/v1/tracks/search', [
                'query' => $query,
                'limit' => $limit,
                'app_name' => 'DYSA',
            ]);

            if (! $response->successful()) {
                return [];
            }

            $items = $response->json('data');
            if (! is_array($items)) {
                return [];
            }

            $tracks = [];
            foreach ($items as $item) {
                $mapped = $this->mapAudiusTrack($item);
                if ($mapped !== null) {
                    $tracks[] = $mapped;
                }
            }

            return $tracks;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Search iTunes Search API for commercial tracks with 600x600 artwork and previewUrl.
     *
     * @return list<array<string, mixed>>
     */
    public function searchItunes(string $query, int $limit = 15): array
    {
        try {
            $response = Http::timeout(6)->get('https://itunes.apple.com/search', [
                'term' => $query,
                'entity' => 'song',
                'limit' => $limit,
            ]);

            if (! $response->successful()) {
                return [];
            }

            $items = $response->json('results');
            if (! is_array($items)) {
                return [];
            }

            $tracks = [];
            foreach ($items as $item) {
                $mapped = $this->mapItunesTrack($item);
                if ($mapped !== null) {
                    $tracks[] = $mapped;
                }
            }

            return $tracks;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Fetch synchronized .lrc lyrics asynchronously via LRCLIB API.
     */
    public function fetchLyricsForTrack(string $title, string $artist): ?string
    {
        return $this->metadataFetcher->fetchLrcLyrics($title, $artist);
    }

    /**
     * Persist an on-demand online track into the local songs table (if not already stored).
     *
     * @param  array<string, mixed>  $data
     */
    public function persistTrack(array $data): Song
    {
        $title = trim((string) ($data['title'] ?? 'Unknown Track'));
        $artist = trim((string) ($data['artist_name'] ?? 'Unknown Artist'));
        $fileUrl = trim((string) ($data['file_url'] ?? ''));
        $baseSlug = Str::slug("{$artist}-{$title}");

        $existing = Song::query()
            ->when($fileUrl !== '', fn ($q) => $q->where('file_path', $fileUrl))
            ->orWhere('slug', $baseSlug)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $slug = $baseSlug !== '' ? $baseSlug : 'track-'.Str::random(8);
        if (Song::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $coverUrl = $data['cover_url'] ?? null;
        if (is_string($coverUrl) && str_starts_with($coverUrl, 'http')) {
            $coverUrl = $this->metadataFetcher->cacheCoverLocally($coverUrl, $slug) ?? $coverUrl;
        }

        $lyrics = $data['lrc_lyrics'] ?? null;
        if (empty($lyrics)) {
            $lyrics = $this->metadataFetcher->fetchLrcLyrics($title, $artist);
        }

        Artist::firstOrCreate(
            ['name' => $artist],
            [
                'genre' => $data['genre'] ?? 'Pop / Streaming',
                'bio' => "{$artist} — tersedia di katalog streaming DYSA.",
                'avatar_url' => $coverUrl,
                'monthly_listeners' => random_int(150000, 12000000),
            ],
        );

        return Song::create([
            'slug' => $slug,
            'title' => $title,
            'artist_name' => $artist,
            'album_name' => $data['album_name'] ?? 'Streaming Single',
            'genre' => $data['genre'] ?? 'Music',
            'release_year' => (int) ($data['release_year'] ?? date('Y')),
            'duration' => max(15, (int) ($data['duration'] ?? 180)),
            'file_path' => $fileUrl !== '' ? $fileUrl : "pending://{$slug}",
            'cover_url' => $coverUrl,
            'lrc_lyrics' => $lyrics,
            'lyrics_offset' => 0.0,
            'is_explicit' => (bool) ($data['is_explicit'] ?? false),
            'play_count' => 0,
            'bpm' => 110,
        ]);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function mapAudiusTrack(array $item): ?array
    {
        $id = (string) ($item['id'] ?? '');
        $title = trim((string) ($item['title'] ?? ''));
        $artist = trim((string) ($item['user']['name'] ?? ''));

        if ($id === '' || $title === '' || $artist === '') {
            return null;
        }

        $artwork = $item['artwork'] ?? [];
        $cover = $artwork['480x480'] ?? $artwork['150x150'] ?? null;

        return [
            'id' => null,
            'external_id' => "audius:{$id}",
            'source' => 'audius',
            'is_local' => false,
            'title' => $title,
            'artist_name' => $artist,
            'album_name' => ($item['mood'] ?? null) ?: (($item['genre'] ?? null) ?: 'Audius Trending'),
            'genre' => ($item['genre'] ?? null) ?: 'Electronic',
            'release_year' => isset($item['release_date']) ? (int) substr((string) $item['release_date'], 0, 4) : (int) date('Y'),
            'duration' => max(30, (int) ($item['duration'] ?? 180)),
            'file_url' => "https://discoveryprovider.audius.co/v1/tracks/{$id}/stream?app_name=DYSA",
            'cover_url' => is_string($cover) ? $cover : null,
            'lrc_lyrics' => null,
            'lyrics_offset' => 0.0,
            'is_explicit' => false,
            'play_count' => (int) ($item['play_count'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function mapItunesTrack(array $item): ?array
    {
        $trackId = (string) ($item['trackId'] ?? '');
        $title = trim((string) ($item['trackName'] ?? ''));
        $artist = trim((string) ($item['artistName'] ?? ''));

        if ($trackId === '' || $title === '' || $artist === '') {
            return null;
        }

        $artwork = (string) ($item['artworkUrl100'] ?? '');
        $cover = $artwork !== '' ? str_replace('100x100bb', '600x600bb', $artwork) : null;
        $releaseYear = isset($item['releaseDate']) ? (int) substr((string) $item['releaseDate'], 0, 4) : (int) date('Y');
        $fullDuration = (int) round(((int) ($item['trackTimeMillis'] ?? 180000)) / 1000);

        return [
            'id' => null,
            'external_id' => "itunes:{$trackId}",
            'source' => 'itunes',
            'is_local' => false,
            'needs_resolve' => true,
            'title' => $title,
            'artist_name' => $artist,
            'album_name' => $item['collectionName'] ?? 'Single',
            'genre' => $item['primaryGenreName'] ?? 'Pop',
            'release_year' => $releaseYear > 1900 ? $releaseYear : (int) date('Y'),
            'duration' => max(60, $fullDuration),
            'file_url' => null,
            'cover_url' => $cover,
            'lrc_lyrics' => null,
            'lyrics_offset' => 0.0,
            'is_explicit' => ($item['trackExplicitness'] ?? '') === 'explicit',
            'play_count' => 0,
        ];
    }
}
