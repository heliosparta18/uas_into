<?php

namespace App\Services;

use App\Models\Artist;
use App\Models\Song;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

class AudioUploadService
{
    public function __construct(
        private readonly MetadataFetcherService $metadataFetcher,
        private readonly ArtistInfoService $artistInfo,
    ) {}

    /**
     * Store an uploaded audio file in public storage and create a Song record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function store(UploadedFile $file, array $attributes = []): Song
    {
        $storedPath = $file->store('songs', 'public');
        $fullPath = storage_path('app/public/'.$storedPath);

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $title = trim((string) ($attributes['title'] ?? '')) ?: Str::headline($baseName);
        $artistName = trim((string) ($attributes['artist_name'] ?? '')) ?: 'Unknown Artist';
        $albumName = trim((string) ($attributes['album_name'] ?? '')) ?: 'Uploaded Singles';

        $duration = (int) ($attributes['duration'] ?? 0);
        if ($duration <= 0) {
            $duration = $this->detectDurationSeconds($fullPath);
        }

        Artist::firstOrCreate(
            ['name' => $artistName],
            [
                'origin' => 'Local Upload',
                'genre' => $attributes['genre'] ?? 'Independent',
                'bio' => "Artis dari koleksi audio lokal {$artistName}.",
            ]
        );
        $this->artistInfo->fetchAndCacheArtistProfile($artistName);

        $coverUrl = $attributes['cover_url'] ?? null;
        if (empty($coverUrl)) {
            $coverUrl = $this->metadataFetcher->fetchCoverUrl($title, $artistName);
        }

        $lrcLyrics = $attributes['lrc_lyrics'] ?? null;
        $lyricsOffset = 0.0;
        if (empty($lrcLyrics)) {
            $best = $this->metadataFetcher->fetchBestLrcCandidate($title, $artistName, $duration > 0 ? (float) $duration : null);
            if ($best !== null) {
                $lrcLyrics = $best['lrc_lyrics'];
                $lyricsOffset = $best['auto_offset'];
            } else {
                $lrcLyrics = $this->metadataFetcher->fetchLrcLyrics($title, $artistName, $duration > 0 ? (float) $duration : null);
            }
        }

        return Song::create([
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'artist_name' => $artistName,
            'album_name' => $albumName,
            'genre' => $attributes['genre'] ?? 'Music',
            'release_year' => (int) ($attributes['release_year'] ?? now()->year),
            'duration' => max(1, $duration),
            'file_path' => 'storage/'.$storedPath,
            'cover_url' => $coverUrl,
            'lrc_lyrics' => $lrcLyrics,
            'lyrics_offset' => $lyricsOffset,
            'is_explicit' => (bool) ($attributes['is_explicit'] ?? false),
            'uploaded_by' => auth()->id(),
        ]);
    }

    private function detectDurationSeconds(string $fullPath): int
    {
        if (! is_file($fullPath)) {
            return 180;
        }

        try {
            $probe = Process::timeout(5)->run([
                'ffprobe',
                '-v',
                'error',
                '-show_entries',
                'format=duration',
                '-of',
                'default=noprint_wrappers=1:nokey=1',
                $fullPath,
            ]);
            if ($probe->successful()) {
                $val = (int) round((float) trim($probe->output()));
                if ($val > 0) {
                    return $val;
                }
            }
        } catch (Throwable) {
            // Fall through to filesize estimate
        }

        $bytes = @filesize($fullPath) ?: 0;
        if ($bytes > 0) {
            // Reasonable ~160kbps average estimate when ffprobe is unavailable
            return max(15, (int) round($bytes / 20000));
        }

        return 180;
    }
}
