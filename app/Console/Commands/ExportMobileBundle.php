<?php

namespace App\Console\Commands;

use App\Models\Artist;
use App\Models\LikedSong;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class ExportMobileBundle extends Command
{
    protected $signature = 'dysa:export-mobile';

    protected $description = 'Export standalone offline static bundle (HTML, JSON, assets, audio) ke mobile-dist/ untuk Capacitor Android';

    public function handle(): int
    {
        $dist = base_path('mobile-dist/www');
        $dirs = [
            $dist,
            "{$dist}/data",
            "{$dist}/assets",
            "{$dist}/assets/songs",
            "{$dist}/assets/covers",
            "{$dist}/assets/artists",
            "{$dist}/assets/brand",
            "{$dist}/images",
        ];

        foreach ($dirs as $dir) {
            File::ensureDirectoryExists($dir);
        }

        // Clean generated data/assets while preserving node_modules, android, package.json, capacitor.config.json
        File::cleanDirectory("{$dist}/data");
        File::cleanDirectory("{$dist}/assets/songs");
        File::cleanDirectory("{$dist}/assets/covers");
        File::cleanDirectory("{$dist}/assets/artists");
        File::cleanDirectory("{$dist}/assets/brand");

        // 1. Copy static UI assets & brand logos
        if (File::exists(public_path('images/hero-bg.jpg'))) {
            File::copy(public_path('images/hero-bg.jpg'), "{$dist}/images/hero-bg.jpg");
        }
        if (File::exists(public_path('favicon.ico'))) {
            File::copy(public_path('favicon.ico'), "{$dist}/favicon.ico");
        }
        if (File::isDirectory(public_path('images/brand'))) {
            File::copyDirectory(public_path('images/brand'), "{$dist}/assets/brand");
        }
        if (File::exists(public_path('assets/liquid-glass.css'))) {
            File::copy(public_path('assets/liquid-glass.css'), "{$dist}/assets/liquid-glass.css");
        }
        if (File::exists(public_path('assets/dysa-audio-engine.js'))) {
            File::copy(public_path('assets/dysa-audio-engine.js'), "{$dist}/assets/dysa-audio-engine.js");
        }

        // 2. Copy all local audio files (public/audio & storage/app/public/songs)
        if (File::isDirectory(public_path('audio'))) {
            foreach (File::files(public_path('audio')) as $file) {
                File::copy($file->getPathname(), "{$dist}/assets/songs/".$file->getFilename());
            }
        }
        if (File::isDirectory(storage_path('app/public/songs'))) {
            foreach (File::files(storage_path('app/public/songs')) as $file) {
                File::copy($file->getPathname(), "{$dist}/assets/songs/".$file->getFilename());
            }
        }

        // 3. Copy all covers & artist photos
        if (File::isDirectory(storage_path('app/public/covers'))) {
            foreach (File::files(storage_path('app/public/covers')) as $file) {
                File::copy($file->getPathname(), "{$dist}/assets/covers/".$file->getFilename());
            }
        }
        if (File::isDirectory(storage_path('app/public/artists'))) {
            foreach (File::files(storage_path('app/public/artists')) as $file) {
                File::copy($file->getPathname(), "{$dist}/assets/artists/".$file->getFilename());
            }
        }

        // 4. Build catalog.json with relative ./assets/ paths
        $songs = Song::query()->orderBy('id')->get()->map(function (Song $song) use ($dist): array {
            $audioRel = $this->resolveSongAsset($song, $dist);
            $coverRel = $this->resolveCoverAsset($song, $dist);

            return [
                'id' => $song->id,
                'slug' => $song->slug,
                'title' => $song->title,
                'artist_name' => $song->artist_name,
                'artist' => $song->artist_name,
                'album_name' => $song->album_name ?? 'Single',
                'album' => $song->album_name ?? 'Single',
                'genre' => $song->genre ?? 'Music',
                'release_year' => $song->release_year,
                'duration' => $song->duration,
                'file_url' => $audioRel,
                'audio_url' => $audioRel,
                'cover_url' => $coverRel,
                'lrc_lyrics' => $song->lrc_lyrics,
                'plain_lyrics' => $song->lrc_lyrics ? preg_replace('/\[\d{1,2}:\d{2}(?:[.:]\d{1,3})?(?:-\d+)?\]\s*/', '', $song->lrc_lyrics) : null,
                'lyrics_offset' => (float) ($song->lyrics_offset ?? 0),
                'is_explicit' => (bool) $song->is_explicit,
                'play_count' => (int) $song->play_count,
            ];
        })->values()->all();

        $artists = Artist::query()->orderBy('name')->get()->map(function (Artist $artist) use ($dist): array {
            $avatarRel = $this->resolveArtistAvatar($artist, $dist);

            return [
                'id' => $artist->id,
                'name' => $artist->name,
                'origin' => $artist->origin,
                'genre' => $artist->genre,
                'bio' => $artist->bio,
                'avatar_url' => $avatarRel,
                'banner_url' => $avatarRel,
                'monthly_listeners' => (int) $artist->monthly_listeners,
                'is_followed' => (bool) $artist->is_followed,
            ];
        })->values()->all();

        $catalogPayload = [
            'exported_at' => now()->toIso8601String(),
            'songs' => $songs,
            'artists' => $artists,
        ];

        File::put(
            "{$dist}/data/catalog.json",
            json_encode($catalogPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        // 5. Render welcome.blade.php as authenticated demo user so 100% of website features are rendered
        $demoUser = User::query()->first();
        $playlists = [];
        $likedSongIds = [];

        if ($demoUser) {
            Auth::login($demoUser);
            $playlists = Playlist::query()
                ->with('songs:id')
                ->where('user_id', $demoUser->id)
                ->orderByRaw('CASE WHEN pinned_order IS NULL THEN 1 ELSE 0 END, pinned_order ASC, id DESC')
                ->get()
                ->map(fn (Playlist $pl): array => [
                    'id' => $pl->id,
                    'name' => $pl->name,
                    'description' => $pl->description,
                    'cover_url' => $pl->cover_url,
                    'pinned_order' => $pl->pinned_order,
                    'share_token' => $pl->share_token,
                    'song_ids' => $pl->songs->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                ])
                ->values()
                ->all();

            $likedSongIds = LikedSong::query()
                ->where('user_id', $demoUser->id)
                ->pluck('song_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        $initialState = [
            'isStandalone' => true,
            'songs' => $songs,
            'artists' => $artists,
            'playlists' => $playlists,
            'likedSongIds' => $likedSongIds,
            'histories' => [],
            'stats' => ['total_minutes' => 0, 'total_plays' => 0, 'top_songs' => [], 'top_artists' => []],
            'shareToken' => null,
            'isAuthenticated' => true,
            'user' => [
                'id' => $demoUser?->id ?? 1,
                'name' => $demoUser?->name ?? 'DYSA Offline',
                'bio' => $demoUser?->bio ?? 'Menikmati musik secara offline di DYSA Mobile.',
                'avatar_url' => null,
                'accent_theme' => '#FFFFFF',
                'audio_settings' => [
                    'crossfade' => 3,
                    'eq_preset' => 'Flat',
                    'speed' => 1.0,
                    'preserve_pitch' => true,
                ],
            ],
        ];

        $html = view('welcome', [
            'databaseConnected' => true,
            'initialState' => $initialState,
        ])->render();

        if ($demoUser) {
            Auth::logout();
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $replacements = [
            "{$appUrl}/assets/" => './assets/',
            "{$appUrl}/images/brand/" => './assets/brand/',
            "{$appUrl}/images/" => './images/',
            "{$appUrl}/favicon.ico" => './favicon.ico',
            'http://127.0.0.1:8000/assets/' => './assets/',
            'http://127.0.0.1:8000/images/brand/' => './assets/brand/',
            'http://127.0.0.1:8000/images/' => './images/',
            'http://127.0.0.1:8000/favicon.ico' => './favicon.ico',
            'http://localhost:8000/assets/' => './assets/',
            'http://localhost:8000/images/brand/' => './assets/brand/',
            'http://localhost:8000/images/' => './images/',
            'http://localhost:8000/favicon.ico' => './favicon.ico',
            'http://localhost/assets/' => './assets/',
            'http://localhost/images/brand/' => './assets/brand/',
            'http://localhost/images/' => './images/',
            'http://localhost/favicon.ico' => './favicon.ico',
            '"/assets/' => '"./assets/',
            '"/images/brand/' => '"./assets/brand/',
            '"/images/' => '"./images/',
            '\'/images/' => '\'./images/',
            '"/favicon.ico"' => '"./favicon.ico"',
            'API & DB Aktif' => 'Offline Ready',
        ];

        $html = str_replace(array_keys($replacements), array_values($replacements), $html);
        $html = (string) preg_replace('/<meta name="csrf-token" content="[^"]*">/', '<meta name="csrf-token" content="offline">', $html);

        File::put("{$dist}/index.html", $html);

        $songFilesCount = count(File::files("{$dist}/assets/songs"));
        $coverFilesCount = count(File::files("{$dist}/assets/covers"));
        $this->info("Export selesai ke mobile-dist/: {$songFilesCount} audio, {$coverFilesCount} cover, ".count($songs).' lagu di catalog.json.');

        return self::SUCCESS;
    }

    private function resolveSongAsset(Song $song, string $dist): ?string
    {
        $filePath = (string) ($song->file_path ?? '');
        if ($filePath !== '' && ! str_starts_with($filePath, 'http') && ! str_starts_with($filePath, 'pending://')) {
            $base = basename($filePath);
            if (is_file("{$dist}/assets/songs/{$base}")) {
                return "./assets/songs/{$base}";
            }
        }

        foreach (['webm', 'm4a', 'mp3', 'ogg'] as $ext) {
            $candidate = "{$song->slug}.{$ext}";
            if (is_file("{$dist}/assets/songs/{$candidate}")) {
                return "./assets/songs/{$candidate}";
            }
        }

        return null;
    }

    private function resolveCoverAsset(Song $song, string $dist): ?string
    {
        $raw = (string) ($song->cover_url ?? '');
        if ($raw !== '') {
            $cleanPath = strtok($raw, '?') ?: $raw;
            $base = basename($cleanPath);
            if ($base !== '' && is_file("{$dist}/assets/covers/{$base}")) {
                return "./assets/covers/{$base}";
            }
        }

        if (is_file("{$dist}/assets/covers/{$song->slug}.jpg")) {
            return "./assets/covers/{$song->slug}.jpg";
        }

        return null;
    }

    private function resolveArtistAvatar(Artist $artist, string $dist): ?string
    {
        $raw = (string) ($artist->avatar_url ?? '');
        if ($raw !== '') {
            $cleanPath = strtok($raw, '?') ?: $raw;
            $base = basename($cleanPath);
            if ($base !== '' && is_file("{$dist}/assets/artists/{$base}")) {
                return "./assets/artists/{$base}";
            }
            if ($base !== '' && is_file("{$dist}/assets/covers/{$base}")) {
                return "./assets/covers/{$base}";
            }
        }

        return null;
    }
}
