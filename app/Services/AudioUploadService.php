<?php

namespace App\Services;

use App\Models\Artist;
use App\Models\Song;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class AudioUploadService
{
    public function __construct(private readonly MetadataFetcherService $metadataFetcher) {}

    /**
     * Store an uploaded audio file in public storage and create a Song record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function store(UploadedFile $file, array $attributes = []): Song
    {
        $storedPath = $file->store('songs', 'public');

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $title = trim((string) ($attributes['title'] ?? '')) ?: Str::headline($baseName);
        $artistName = trim((string) ($attributes['artist_name'] ?? '')) ?: 'Unknown Artist';
        $albumName = trim((string) ($attributes['album_name'] ?? '')) ?: 'Uploaded Singles';

        Artist::firstOrCreate(
            ['name' => $artistName],
            [
                'origin' => 'Local Upload',
                'genre' => $attributes['genre'] ?? 'Independent',
                'bio' => "Artis dari koleksi audio lokal {$artistName}.",
            ]
        );

        $coverUrl = $attributes['cover_url'] ?? null;
        if (empty($coverUrl)) {
            $coverUrl = $this->metadataFetcher->fetchCoverUrl($title, $artistName);
        }

        $lrcLyrics = $attributes['lrc_lyrics'] ?? null;
        if (empty($lrcLyrics)) {
            $lrcLyrics = $this->metadataFetcher->fetchLrcLyrics($title, $artistName);
        }

        return Song::create([
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'artist_name' => $artistName,
            'album_name' => $albumName,
            'genre' => $attributes['genre'] ?? 'Music',
            'release_year' => (int) ($attributes['release_year'] ?? now()->year),
            'duration' => max(0, (int) ($attributes['duration'] ?? 180)),
            'file_path' => 'storage/'.$storedPath,
            'cover_url' => $coverUrl,
            'lrc_lyrics' => $lrcLyrics,
            'is_explicit' => (bool) ($attributes['is_explicit'] ?? false),
        ]);
    }
}
