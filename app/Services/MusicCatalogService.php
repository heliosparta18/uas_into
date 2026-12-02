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
        private readonly ArtistInfoService $artistInfo,
    ) {}

    /**
     * Fetch popular trending tracks (Indonesia & International) via iTunes Search API.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrending(int $limit = 16): array
    {
        return Cache::remember("dysa:itunes:trending:{$limit}", now()->addMinutes(30), function () use ($limit): array {
            $queries = [
                'Nadhif Basalamah Bergema Sampai Selamanya',
                'Tulus Hati-Hati di Jalan',
                'Banda Neira Sampai Jadi Debu',
                'The Weeknd Blinding Lights',
                'Taylor Swift Style',
                'Bruno Mars Locked Out of Heaven',
                'Katy Perry The One That Got Away',
                'James Arthur A Year Ago',
                'SZA Kill Bill',
                'Billie Eilish Birds of a Feather',
                'Sabrina Carpenter Espresso',
                'Arctic Monkeys 505',
            ];

            $tracks = [];
            $seen = [];

            foreach ($queries as $q) {
                if (count($tracks) >= $limit) {
                    break;
                }

                foreach ($this->searchItunes($q, 2) as $track) {
                    $key = strtolower($track['title'].'|'.$track['artist_name']);
                    if (! isset($seen[$key])) {
                        $seen[$key] = true;
                        $tracks[] = $track;
                        if (count($tracks) >= $limit) {
                            break;
                        }
                    }
                }
            }

            return $tracks;
        });
    }

    /**
     * Search popular commercial catalog via iTunes Search API.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, int $itunesLimit = 20): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'dysa:catalog:search:'.md5(strtolower($query).":{$itunesLimit}");

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($query, $itunesLimit): array {
            $results = [];
            $seen = [];

            foreach ($this->searchItunes($query, $itunesLimit, true) as $track) {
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
     * Search iTunes Search API for official metadata, 600x600 artwork, and stream fallback.
     *
     * @return list<array<string, mixed>>
     */
    public function searchItunes(string $query, int $limit = 15, bool $allowExplicitFilterBypass = false): array
    {
        try {
            $response = Http::timeout(6)->get('https://itunes.apple.com/search', [
                'term' => $query,
                'entity' => 'song',
                'limit' => min(25, $limit + 5),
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
                if ($mapped === null) {
                    continue;
                }
                if ($this->isBlockedVersion($mapped['title'], $mapped['artist_name'], $allowExplicitFilterBypass ? $query : '')) {
                    continue;
                }
                $tracks[] = $mapped;
                if (count($tracks) >= $limit) {
                    break;
                }
            }

            return $tracks;
        } catch (Throwable) {
            return [];
        }
    }

    public function isBlockedVersion(string $title, string $artist, string $explicitQuery = ''): bool
    {
        $blacklist = [
            'karaoke',
            'originally performed by',
            'instrumental version',
            'tribute',
            'ringtone',
            'cover by',
        ];

        $haystack = strtolower("{$title} {$artist}");
        $queryLower = strtolower($explicitQuery);

        foreach ($blacklist as $term) {
            if (str_contains($haystack, $term) && ! str_contains($queryLower, $term)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fetch synchronized .lrc lyrics asynchronously via LRCLIB API.
     */
    public function fetchLyricsForTrack(string $title, string $artist): ?string
    {
        return $this->metadataFetcher->fetchLrcLyrics($title, $artist);
    }

    /**
     * Persist an on-demand online track into the local songs table with HD cover & LRC lyrics.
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
                'genre' => $data['genre'] ?? 'Pop',
                'bio' => "{$artist} — artis populer di katalog DYSA.",
                'avatar_url' => $coverUrl,
                'monthly_listeners' => random_int(500000, 35000000),
            ],
        );

        $song = Song::create([
            'slug' => $slug,
            'title' => $title,
            'artist_name' => $artist,
            'album_name' => $data['album_name'] ?? 'Single',
            'genre' => $data['genre'] ?? 'Pop',
            'release_year' => (int) ($data['release_year'] ?? date('Y')),
            'duration' => max(30, (int) ($data['duration'] ?? 180)),
            'file_path' => $fileUrl !== '' ? $fileUrl : "pending://{$slug}",
            'cover_url' => $coverUrl,
            'lrc_lyrics' => $lyrics,
            'lyrics_offset' => 0.0,
            'is_explicit' => (bool) ($data['is_explicit'] ?? false),
            'play_count' => 0,
            'bpm' => 112,
        ]);

        $this->artistInfo->fetchAndCacheArtistProfile($artist);

        return $song;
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
