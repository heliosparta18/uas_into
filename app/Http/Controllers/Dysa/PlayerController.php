<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\LikedSong;
use App\Models\PlayHistory;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Services\ArtistInfoService;
use App\Services\AudioUploadService;
use App\Services\MetadataFetcherService;
use App\Services\MusicCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class PlayerController extends Controller
{
    public function index(Request $request, ?string $shareToken = null): View
    {
        $databaseConnected = false;

        try {
            DB::connection()->getPdo();
            $databaseConnected = Schema::hasTable('songs');
        } catch (Throwable) {
            $databaseConnected = false;
        }

        if (! $databaseConnected) {
            return view('welcome', [
                'databaseConnected' => false,
                'initialState' => [
                    'songs' => [],
                    'artists' => [],
                    'playlists' => [],
                    'likedSongIds' => [],
                    'histories' => [],
                    'stats' => ['total_minutes' => 0, 'total_plays' => 0, 'top_songs' => [], 'top_artists' => []],
                    'shareToken' => $shareToken,
                    'user' => ['id' => null, 'name' => 'DYSA Listener', 'bio' => '', 'avatar_url' => null, 'accent_theme' => '#22C55E', 'audio_settings' => []],
                ],
            ]);
        }

        $user = $request->user();

        $songs = Song::query()->orderBy('id')->get()->map(fn (Song $s): array => $this->formatSong($s));
        $artists = Artist::query()->orderBy('name')->get();
        $playlists = Playlist::query()
            ->with(['songs' => fn ($q) => $q->orderBy('playlist_song.position')])
            ->where(function ($q) use ($user, $shareToken): void {
                if ($user !== null) {
                    $q->where('user_id', $user->id);
                } else {
                    $q->whereRaw('1 = 0');
                }
                if ($shareToken) {
                    $q->orWhere('share_token', $shareToken);
                }
            })
            ->orderByRaw('pinned_order IS NULL, pinned_order ASC, id DESC')
            ->get()
            ->map(fn (Playlist $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'cover_url' => $p->cover_url,
                'share_token' => $p->share_token,
                'pinned_order' => $p->pinned_order,
                'song_ids' => $p->songs->pluck('id')->values()->all(),
                'added_dates' => $p->songs->mapWithKeys(fn (Song $s): array => [
                    $s->id => optional($s->pivot->added_at)->toDateString() ?? now()->toDateString(),
                ])->all(),
            ]);

        $likedSongIds = $user !== null
            ? LikedSong::query()->where('user_id', $user->id)->pluck('song_id')->values()->all()
            : [];

        $histories = $user !== null
            ? PlayHistory::query()
                ->with('song')
                ->where('user_id', $user->id)
                ->latest('played_at')
                ->limit(25)
                ->get()
                ->map(fn (PlayHistory $h): array => [
                    'song_id' => $h->song_id,
                    'title' => $h->song?->title,
                    'artist_name' => $h->song?->artist_name,
                    'cover_url' => $h->song?->cover_url,
                    'played_at' => $h->played_at?->diffForHumans() ?? 'Baru saja',
                    'duration_listened' => $h->duration_listened,
                ])
            : [];

        $stats = $user !== null
            ? $this->buildListeningStats($user)
            : ['total_minutes' => 0, 'total_plays' => 0, 'top_songs' => [], 'top_artists' => []];

        return view('welcome', [
            'databaseConnected' => $databaseConnected,
            'initialState' => [
                'songs' => $songs,
                'artists' => $artists,
                'playlists' => $playlists,
                'likedSongIds' => $likedSongIds,
                'histories' => $histories,
                'stats' => $stats,
                'shareToken' => $shareToken,
                'isAuthenticated' => $request->user() !== null,
                'user' => [
                    'id' => $user?->id,
                    'name' => $user?->name ?? 'DYSA Listener',
                    'bio' => $user?->bio ?? 'Menikmati musik dengan antarmuka Monochrome Smoked Glass.',
                    'avatar_url' => $user?->avatar_url,
                    'accent_theme' => $user?->accent_theme ?? '#22C55E',
                    'audio_settings' => $user?->audio_settings ?? [
                        'crossfade' => 3,
                        'eq_preset' => 'Flat',
                        'speed' => 1.0,
                        'preserve_pitch' => true,
                    ],
                ],
            ],
        ]);
    }

    public function uploadSong(Request $request, AudioUploadService $uploader): JsonResponse
    {
        $data = $request->validate([
            'audio' => ['required', 'file', 'mimes:mp3,flac,wav,ogg,m4a', 'max:30720'],
            'title' => ['nullable', 'string', 'max:150'],
            'artist_name' => ['nullable', 'string', 'max:150'],
            'album_name' => ['nullable', 'string', 'max:150'],
            'genre' => ['nullable', 'string', 'max:80'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:7200'],
            'cover_url' => ['nullable', 'url', 'max:500'],
            'lrc_lyrics' => ['nullable', 'string'],
            'is_explicit' => ['nullable', 'boolean'],
        ]);

        $song = $uploader->store($request->file('audio'), $data);

        return response()->json([
            'message' => 'Lagu berhasil diunggah.',
            'song' => $this->formatSong($song),
        ], 201);
    }

    public function updateSong(Request $request, Song $song): JsonResponse
    {
        $user = $request->user();
        if ($user === null || ((int) $song->uploaded_by !== (int) $user->id && ! $user->isAdmin())) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah lagu ini.');
        }

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'artist_name' => ['sometimes', 'required', 'string', 'max:150'],
            'album_name' => ['nullable', 'string', 'max:150'],
            'cover_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $str = (string) $value;
                    if (str_contains($str, '..')) {
                        $fail('Path cover tidak valid.');

                        return;
                    }
                    $isHttp = filter_var($str, FILTER_VALIDATE_URL) !== false
                        && in_array(strtolower((string) parse_url($str, PHP_URL_SCHEME)), ['http', 'https'], true);
                    $isLocalCover = str_starts_with($str, '/storage/covers/');
                    if (! $isHttp && ! $isLocalCover) {
                        $fail('Cover URL harus berupa URL http/https atau path /storage/covers/.');
                    }
                },
            ],
            'lrc_lyrics' => ['nullable', 'string'],
            'lyrics_offset' => ['sometimes', 'numeric', 'min:-15', 'max:15'],
            'is_explicit' => ['sometimes', 'boolean'],
        ]);

        $song->update($data);

        return response()->json([
            'message' => 'Metadata lagu berhasil diperbarui.',
            'song' => $this->formatSong($song->fresh()),
        ]);
    }

    public function fetchMetadata(Song $song, MetadataFetcherService $fetcher): JsonResponse
    {
        $updated = $fetcher->enrichSong($song);

        return response()->json([
            'message' => 'Metadata berhasil disinkronkan.',
            'song' => $this->formatSong($updated),
        ]);
    }

    public function recordPlay(Request $request, Song $song): JsonResponse
    {
        $data = $request->validate([
            'duration_listened' => ['nullable', 'integer', 'min:0', 'max:7200'],
        ]);

        $song->increment('play_count');
        $user = $this->resolveListener($request);

        PlayHistory::create([
            'user_id' => $user?->id,
            'song_id' => $song->id,
            'played_at' => now(),
            'duration_listened' => (int) ($data['duration_listened'] ?? $song->duration),
        ]);

        return response()->json([
            'play_count' => $song->fresh()->play_count,
            'stats' => $this->buildListeningStats($user),
        ]);
    }

    public function toggleLike(Request $request, Song $song): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401, 'Silakan masuk terlebih dahulu.');

        $existing = LikedSong::query()
            ->where('song_id', $song->id)
            ->where('user_id', $user->id)
            ->first();
        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            LikedSong::create([
                'user_id' => $user?->id,
                'song_id' => $song->id,
                'created_at' => now(),
            ]);
            $liked = true;
        }

        return response()->json(['liked' => $liked, 'song_id' => $song->id]);
    }

    public function toggleFollowArtist(Artist $artist): JsonResponse
    {
        $artist->is_followed = ! $artist->is_followed;
        $artist->save();

        return response()->json(['is_followed' => $artist->is_followed, 'artist' => $artist]);
    }

    public function artistInfo(Request $request, ArtistInfoService $artistInfo): JsonResponse
    {
        $name = trim($request->string('name')->toString());
        if ($name === '') {
            return response()->json(['artist' => null], 422);
        }

        $artist = $artistInfo->fetchAndCacheArtistProfile($name);

        return response()->json(['artist' => $artist]);
    }

    public function trending(MusicCatalogService $catalog): JsonResponse
    {
        return response()->json([
            'tracks' => $catalog->getTrending(20),
        ]);
    }

    public function storeOnDemand(Request $request, MusicCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'artist_name' => ['required', 'string', 'max:255'],
            'album_name' => ['nullable', 'string', 'max:255'],
            'genre' => ['nullable', 'string', 'max:120'],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'duration' => ['nullable', 'integer', 'min:1'],
            'file_url' => ['nullable', 'url:http,https', 'max:1000'],
            'cover_url' => ['nullable', 'url:http,https', 'max:1000'],
            'lrc_lyrics' => ['nullable', 'string'],
            'is_explicit' => ['nullable', 'boolean'],
        ]);

        $song = $catalog->persistTrack($data);

        return response()->json([
            'song' => $this->formatSong($song),
        ], 201);
    }

    public function fetchOnlineLyrics(Request $request, MusicCatalogService $catalog): JsonResponse
    {
        $title = trim($request->string('title')->toString());
        $artist = trim($request->string('artist')->toString());
        $songId = $request->integer('song_id');

        if ($title === '' || $artist === '') {
            return response()->json(['lrc_lyrics' => null]);
        }

        $lyrics = $catalog->fetchLyricsForTrack($title, $artist);

        if ($lyrics !== null && $songId > 0) {
            $song = Song::query()->find($songId);
            if ($song !== null && empty($song->lrc_lyrics)) {
                $song->lrc_lyrics = $lyrics;
                $song->save();
            }
        }

        return response()->json(['lrc_lyrics' => $lyrics]);
    }

    public function lyricCandidates(Request $request, MetadataFetcherService $fetcher): JsonResponse
    {
        $title = trim($request->string('title')->toString());
        $artist = trim($request->string('artist')->toString());

        if ($title === '' || $artist === '') {
            return response()->json(['candidates' => []]);
        }

        return response()->json([
            'candidates' => $fetcher->searchLrcCandidates($title, $artist),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSong(Song $song): array
    {
        return [
            'id' => $song->id,
            'slug' => $song->slug,
            'title' => $song->title,
            'artist_name' => $song->artist_name,
            'album_name' => $song->album_name ?? 'Single',
            'genre' => $song->genre ?? 'Music',
            'release_year' => $song->release_year,
            'duration' => $song->duration,
            'file_url' => route('dysa.stream.proxy', $song).'?v='.($song->updated_at?->timestamp ?? time()),
            'cover_url' => $song->cover_url,
            'lrc_lyrics' => $song->lrc_lyrics,
            'lyrics_offset' => (float) ($song->lyrics_offset ?? 0),
            'is_explicit' => $song->is_explicit,
            'play_count' => $song->play_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildListeningStats(?User $user): array
    {
        $totalSeconds = (int) PlayHistory::query()
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->sum('duration_listened');

        $totalPlays = (int) PlayHistory::query()
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $topSongs = Song::query()->orderByDesc('play_count')->limit(5)->get(['id', 'title', 'artist_name', 'play_count', 'cover_url']);
        $topArtists = Song::query()
            ->select('artist_name', DB::raw('SUM(play_count) as total_plays'))
            ->groupBy('artist_name')
            ->orderByDesc('total_plays')
            ->limit(5)
            ->get();

        return [
            'total_minutes' => (int) round($totalSeconds / 60),
            'total_plays' => $totalPlays,
            'top_songs' => $topSongs,
            'top_artists' => $topArtists,
        ];
    }

    private function resolveListener(Request $request): ?User
    {
        return $request->user();
    }
}
