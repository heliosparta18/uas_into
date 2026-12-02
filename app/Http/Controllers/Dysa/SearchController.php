<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\MusicCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, MusicCatalogService $catalog): JsonResponse
    {
        $q = trim($request->string('q')->toString());

        if ($q === '') {
            return response()->json([
                'songs' => [],
                'artists' => [],
                'playlists' => [],
                'albums' => [],
            ]);
        }

        $localSongs = Song::query()
            ->where('title', 'like', "%{$q}%")
            ->orWhere('artist_name', 'like', "%{$q}%")
            ->orWhere('album_name', 'like', "%{$q}%")
            ->limit(10)
            ->get()
            ->map(fn (Song $song): array => [
                'id' => $song->id,
                'slug' => $song->slug,
                'is_local' => true,
                'title' => $song->title,
                'artist_name' => $song->artist_name,
                'album_name' => $song->album_name ?? 'Single',
                'genre' => $song->genre ?? 'Music',
                'release_year' => $song->release_year,
                'duration' => $song->duration,
                'file_url' => str_starts_with((string) $song->file_path, 'http')
                    ? $song->file_path
                    : asset($song->file_path),
                'cover_url' => $song->cover_url,
                'lrc_lyrics' => $song->lrc_lyrics,
                'lyrics_offset' => (float) ($song->lyrics_offset ?? 0),
                'is_explicit' => $song->is_explicit,
                'play_count' => $song->play_count,
            ])
            ->values()
            ->all();

        $onlineSongs = $catalog->search($q, 10, 15);
        $mergedSongs = $localSongs;
        $seen = [];

        foreach ($localSongs as $song) {
            $seen[strtolower($song['title'].'|'.$song['artist_name'])] = true;
        }

        foreach ($onlineSongs as $track) {
            $key = strtolower($track['title'].'|'.$track['artist_name']);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $mergedSongs[] = $track;
            }
        }

        $artists = Artist::query()
            ->where('name', 'like', "%{$q}%")
            ->orWhere('genre', 'like', "%{$q}%")
            ->limit(6)
            ->get();

        $playlists = Playlist::query()
            ->where('name', 'like', "%{$q}%")
            ->limit(6)
            ->get();

        $albums = Song::query()
            ->select('album_name', 'artist_name', 'cover_url', 'release_year')
            ->where('album_name', 'like', "%{$q}%")
            ->distinct()
            ->limit(6)
            ->get();

        return response()->json([
            'songs' => $mergedSongs,
            'artists' => $artists,
            'playlists' => $playlists,
            'albums' => $albums,
        ]);
    }
}
