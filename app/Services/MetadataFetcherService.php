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
     * Fetch synchronized LRC lyrics from LRCLIB API.
     */
    public function fetchLrcLyrics(string $title, string $artist): ?string
    {
        try {
            $response = Http::timeout(5)->get('https://lrclib.net/api/get', [
                'track_name' => $title,
                'artist_name' => $artist,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $synced = $response->json('syncedLyrics');
            if (is_string($synced) && trim($synced) !== '') {
                return $synced;
            }

            $plain = $response->json('plainLyrics');

            return is_string($plain) && trim($plain) !== '' ? $plain : null;
        } catch (Throwable) {
            return null;
        }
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
