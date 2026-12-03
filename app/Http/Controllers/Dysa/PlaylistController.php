<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'cover_url' => ['nullable', 'string'],
            'song_ids' => ['sometimes', 'array'],
            'song_ids.*' => ['integer', 'exists:songs,id'],
        ]);

        $user = $request->user();
        abort_if($user === null, 401, 'Silakan masuk terlebih dahulu.');

        $playlist = Playlist::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'cover_url' => $data['cover_url'] ?? null,
            'is_public' => true,
        ]);

        foreach (array_values($data['song_ids'] ?? []) as $index => $songId) {
            $playlist->songs()->attach($songId, [
                'position' => $index,
                'added_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Playlist berhasil dibuat.',
            'playlist' => $this->formatPlaylist($playlist->load('songs')),
        ], 201);
    }

    public function update(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylistOwner($request, $playlist);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:1', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'cover_url' => ['nullable', 'string'],
            'toggle_pin' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['toggle_pin'])) {
            if ($playlist->pinned_order !== null) {
                $playlist->pinned_order = null;
            } else {
                $pinnedCount = Playlist::query()->whereNotNull('pinned_order')->count();
                if ($pinnedCount >= 4) {
                    return response()->json(['message' => 'Maksimal 4 playlist yang dapat disematkan.'], 422);
                }
                $maxOrder = (int) Playlist::query()->max('pinned_order');
                $playlist->pinned_order = $maxOrder + 1;
            }
        }

        unset($data['toggle_pin']);
        $playlist->fill($data);
        $playlist->save();

        return response()->json([
            'message' => 'Playlist berhasil diperbarui.',
            'playlist' => $this->formatPlaylist($playlist->load('songs')),
        ]);
    }

    public function destroy(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylistOwner($request, $playlist);
        $playlist->delete();

        return response()->json(['message' => 'Playlist berhasil dihapus.']);
    }

    public function addSong(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylistOwner($request, $playlist);
        $data = $request->validate([
            'song_id' => ['required', 'integer', 'exists:songs,id'],
        ]);

        if (! $playlist->songs()->where('songs.id', $data['song_id'])->exists()) {
            $nextPos = ((int) $playlist->songs()->max('playlist_song.position')) + 1;
            $playlist->songs()->attach($data['song_id'], [
                'position' => $nextPos,
                'added_at' => now(),
            ]);
        }

        return response()->json([
            'playlist' => $this->formatPlaylist($playlist->load('songs')),
        ]);
    }

    public function removeSong(Request $request, Playlist $playlist, Song $song): JsonResponse
    {
        $this->authorizePlaylistOwner($request, $playlist);
        $playlist->songs()->detach($song->id);

        return response()->json([
            'playlist' => $this->formatPlaylist($playlist->load('songs')),
        ]);
    }

    public function reorderSongs(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylistOwner($request, $playlist);
        $data = $request->validate([
            'song_ids' => ['required', 'array', 'min:1'],
            'song_ids.*' => ['integer', 'exists:songs,id'],
        ]);

        foreach (array_values($data['song_ids']) as $position => $songId) {
            $playlist->songs()->updateExistingPivot($songId, ['position' => $position]);
        }

        return response()->json([
            'playlist' => $this->formatPlaylist($playlist->load('songs')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPlaylist(Playlist $playlist): array
    {
        return [
            'id' => $playlist->id,
            'name' => $playlist->name,
            'description' => $playlist->description,
            'cover_url' => $playlist->cover_url,
            'share_token' => $playlist->share_token,
            'pinned_order' => $playlist->pinned_order,
            'song_ids' => $playlist->songs->pluck('id')->values()->all(),
        ];
    }

    private function authorizePlaylistOwner(Request $request, Playlist $playlist): void
    {
        $user = $request->user();
        abort_if($user === null, 401, 'Silakan masuk terlebih dahulu.');

        if ((int) $playlist->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah playlist ini.');
        }
    }
}
