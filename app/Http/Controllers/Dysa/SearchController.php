<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request): JsonResponse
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

        $songs = Song::query()
            ->where('title', 'like', "%{$q}%")
            ->orWhere('artist_name', 'like', "%{$q}%")
            ->orWhere('album_name', 'like', "%{$q}%")
            ->limit(10)
            ->get();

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
            'songs' => $songs,
            'artists' => $artists,
            'playlists' => $playlists,
            'albums' => $albums,
        ]);
    }
}
