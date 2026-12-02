<?php

namespace App\Services;

use App\Models\Artist;
use App\Models\Song;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ArtistInfoService
{
    public function fetchAndCacheArtistProfile(string $artistName, bool $force = false): Artist
    {
        $artistName = trim($artistName);
        $existing = Artist::query()->where('name', $artistName)->first();

        if (! $force && $existing !== null && ! $this->isGenericBio($existing->bio) && ! empty($existing->avatar_url)) {
            return $existing;
        }

        $primaryName = $this->extractPrimaryArtistName($artistName);
        $slug = Str::slug($artistName) ?: 'artist-'.Str::random(6);

        $wiki = $this->fetchFromWikipedia($primaryName);
        $deezer = $this->fetchFromDeezer($primaryName);
        $itunesGenre = $this->fetchGenreFromItunes($primaryName);

        $remotePhoto = $deezer['picture'] ?? $wiki['image'] ?? $existing?->avatar_url;
        $cachedAvatar = null;
        if (is_string($remotePhoto) && str_starts_with($remotePhoto, 'http')) {
            $cachedAvatar = $this->cacheArtistImageLocally($remotePhoto, $slug);
        }

        $avatarUrl = $cachedAvatar ?? $remotePhoto ?? $existing?->avatar_url;
        $bannerUrl = $wiki['image'] ?? $avatarUrl ?? $existing?->banner_url;

        $bio = $wiki['bio'] ?? null;
        if (empty($bio)) {
            $bio = ! $this->isGenericBio($existing?->bio)
                ? $existing->bio
                : "{$artistName} adalah musisi dan penulis lagu yang karyanya tersedia di katalog streaming DYSA.";
        }

        $genre = $existing?->genre;
        if (empty($genre) || str_contains(strtolower($genre), 'streaming')) {
            $genre = $itunesGenre ?? $wiki['genre'] ?? $genre ?? 'Pop / Contemporary';
        }

        $origin = $existing?->origin ?: ($wiki['origin'] ?? 'Internasional');

        $songListeners = (int) Song::query()
            ->where('artist_name', $artistName)
            ->sum('play_count') * 1250;
        $deezerFans = (int) ($deezer['fans'] ?? 0);
        $monthlyListeners = max(
            (int) ($existing?->monthly_listeners ?? 0),
            $deezerFans,
            $songListeners,
            185000,
        );

        return Artist::updateOrCreate(
            ['name' => $artistName],
            [
                'bio' => $bio,
                'avatar_url' => $avatarUrl,
                'banner_url' => $bannerUrl,
                'genre' => $genre,
                'origin' => $origin,
                'monthly_listeners' => $monthlyListeners,
            ],
        );
    }

    public function extractPrimaryArtistName(string $artistName): string
    {
        $clean = preg_replace('/\s*(&|,|feat\.|ft\.|featuring|x|×)\s+.*/i', '', $artistName);

        return trim((string) ($clean ?: $artistName));
    }

    private function isGenericBio(?string $bio): bool
    {
        if ($bio === null || trim($bio) === '') {
            return true;
        }

        $lower = strtolower($bio);

        return str_contains($lower, 'tersedia di katalog streaming dysa')
            || str_contains($lower, 'artis populer di katalog dysa');
    }

    /**
     * @return array{bio?: string, image?: string, origin?: string, genre?: string}
     */
    private function fetchFromWikipedia(string $artistName): array
    {
        foreach (['id', 'en'] as $lang) {
            try {
                $search = Http::timeout(6)
                    ->withHeaders(['User-Agent' => 'DYSA-Audio-Player/1.0 (https://dysa.local)'])
                    ->get("https://{$lang}.wikipedia.org/w/api.php", [
                        'action' => 'query',
                        'list' => 'search',
                        'srsearch' => "{$artistName} singer OR musician OR band OR rapper",
                        'format' => 'json',
                        'srlimit' => 2,
                    ]);

                if (! $search->successful()) {
                    continue;
                }

                $hits = $search->json('query.search');
                if (! is_array($hits) || empty($hits[0]['title'])) {
                    continue;
                }

                $pageTitle = (string) $hits[0]['title'];
                $summary = Http::timeout(6)
                    ->withHeaders(['User-Agent' => 'DYSA-Audio-Player/1.0 (https://dysa.local)'])
                    ->get("https://{$lang}.wikipedia.org/api/rest_v1/page/summary/".rawurlencode($pageTitle));

                if (! $summary->successful()) {
                    continue;
                }

                $extract = trim((string) ($summary->json('extract') ?? ''));
                $description = trim((string) ($summary->json('description') ?? ''));
                if ($extract === '' || str_contains(strtolower($summary->json('type') ?? ''), 'disambiguation')) {
                    continue;
                }

                // Verify relevance: ensure artist name appears in title or extract
                if (! str_contains(strtolower($pageTitle.' '.$extract), strtolower(explode(' ', $artistName)[0]))) {
                    continue;
                }

                $image = $summary->json('originalimage.source') ?? $summary->json('thumbnail.source');

                return array_filter([
                    'bio' => $extract,
                    'image' => is_string($image) ? $image : null,
                    'origin' => $this->inferOrigin($description.' '.$extract),
                    'genre' => $this->inferGenre($description.' '.$extract),
                ]);
            } catch (Throwable) {
                continue;
            }
        }

        return [];
    }

    /**
     * @return array{picture?: string, fans?: int}
     */
    private function fetchFromDeezer(string $artistName): array
    {
        try {
            $res = Http::timeout(6)->get('https://api.deezer.com/search/artist', [
                'q' => $artistName,
                'limit' => 1,
            ]);

            if (! $res->successful()) {
                return [];
            }

            $item = $res->json('data.0');
            if (! is_array($item)) {
                return [];
            }

            return array_filter([
                'picture' => $item['picture_xl'] ?? $item['picture_big'] ?? $item['picture_medium'] ?? null,
                'fans' => isset($item['nb_fan']) ? (int) $item['nb_fan'] : null,
            ]);
        } catch (Throwable) {
            return [];
        }
    }

    private function fetchGenreFromItunes(string $artistName): ?string
    {
        try {
            $res = Http::timeout(5)->get('https://itunes.apple.com/search', [
                'term' => $artistName,
                'entity' => 'musicArtist',
                'limit' => 1,
            ]);

            $genre = $res->json('results.0.primaryGenreName');

            return is_string($genre) && $genre !== '' ? $genre : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function cacheArtistImageLocally(string $url, string $slug): ?string
    {
        try {
            $res = Http::timeout(7)
                ->withHeaders(['User-Agent' => 'DYSA-Audio-Player/1.0'])
                ->get($url);

            if (! $res->successful() || strlen($res->body()) < 500) {
                return null;
            }

            Storage::disk('public')->makeDirectory('artists');
            $path = "artists/{$slug}.jpg";
            Storage::disk('public')->put($path, $res->body());

            return asset('storage/'.$path);
        } catch (Throwable) {
            return null;
        }
    }

    private function inferOrigin(string $text): ?string
    {
        $map = [
            'jakarta' => 'Jakarta, Indonesia',
            'bandung' => 'Bandung, Indonesia',
            'new jersey' => 'New Jersey, AS',
            'atlanta' => 'Atlanta, AS',
            'los angeles' => 'Los Angeles, AS',
            'indonesia' => 'Indonesia',
            'american' => 'Amerika Serikat',
            'canada' => 'Kanada',
            'canadian' => 'Kanada',
            'british' => 'Inggris',
            'english' => 'Inggris',
            'australian' => 'Australia',
        ];

        $lower = strtolower($text);
        foreach ($map as $needle => $label) {
            if (str_contains($lower, $needle)) {
                return $label;
            }
        }

        return null;
    }

    private function inferGenre(string $text): ?string
    {
        $genres = [
            'indie pop' => 'Indie Pop',
            'synth-pop' => 'Synth-Pop',
            'hip hop' => 'Hip-Hop / Rap',
            'rapper' => 'Hip-Hop / Rap',
            'r&b' => 'R&B / Soul',
            'pop' => 'Pop',
            'rock' => 'Rock',
            'electronic' => 'Electronic',
            'folk' => 'Indie Folk',
        ];

        $lower = strtolower($text);
        foreach ($genres as $needle => $label) {
            if (str_contains($lower, $needle)) {
                return $label;
            }
        }

        return null;
    }
}
