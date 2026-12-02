<?php

namespace App\Services;

use App\Models\Song;
use Illuminate\Support\Facades\Http;
use Throwable;

class MetadataFetcherService
{
    /**
     * Fetch album cover art URL from iTunes Search API.
     */
    public function fetchCoverUrl(string $title, string $artist): ?string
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

            return str_replace('100x100bb', '600x600bb', $artwork);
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
            $cover = $this->fetchCoverUrl($song->title, $song->artist_name);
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
