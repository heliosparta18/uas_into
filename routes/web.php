<?php

use App\Http\Controllers\Dysa\AuthController;
use App\Http\Controllers\Dysa\PlayerController;
use App\Http\Controllers\Dysa\PlaylistController;
use App\Http\Controllers\Dysa\ProfileController;
use App\Http\Controllers\Dysa\SearchController;
use App\Http\Controllers\StreamController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PlayerController::class, 'index'])->name('dysa.home');
Route::get('/playlist/{shareToken}', [PlayerController::class, 'index'])->name('dysa.playlist.share');
Route::get('/stream/song/{song}', [StreamController::class, 'streamSong'])->name('dysa.stream.song');
Route::get('/stream/proxy/{song}', [StreamController::class, 'streamSong'])->name('dysa.stream.proxy');

Route::prefix('dysa')->group(function (): void {
    Route::get('/search', [SearchController::class, 'index'])->name('dysa.search');
    Route::get('/catalog/trending', [PlayerController::class, 'trending'])->name('dysa.catalog.trending');
    Route::get('/lyrics/fetch', [PlayerController::class, 'fetchOnlineLyrics'])->name('dysa.lyrics.fetch');
    Route::get('/lyrics/candidates', [PlayerController::class, 'lyricCandidates'])->name('dysa.lyrics.candidates');
    Route::get('/artist/info', [PlayerController::class, 'artistInfo'])->name('dysa.artist.info');

    Route::post('/songs/on-demand', [PlayerController::class, 'storeOnDemand'])->name('dysa.songs.on-demand');
    Route::post('/songs/{song}/play', [PlayerController::class, 'recordPlay'])->name('dysa.songs.play');

    Route::middleware('auth')->group(function (): void {
        Route::post('/songs/upload', [PlayerController::class, 'uploadSong'])->name('dysa.songs.upload');
        Route::put('/songs/{song}', [PlayerController::class, 'updateSong'])->name('dysa.songs.update');
        Route::post('/songs/{song}/fetch-metadata', [PlayerController::class, 'fetchMetadata'])->name('dysa.songs.fetch');
        Route::post('/songs/{song}/like', [PlayerController::class, 'toggleLike'])->name('dysa.songs.like');

        Route::post('/artists/{artist}/follow', [PlayerController::class, 'toggleFollowArtist'])->name('dysa.artists.follow');

        Route::post('/playlists', [PlaylistController::class, 'store'])->name('dysa.playlists.store');
        Route::put('/playlists/{playlist}', [PlaylistController::class, 'update'])->name('dysa.playlists.update');
        Route::post('/playlists/{playlist}/pin', [PlaylistController::class, 'update'])->name('dysa.playlists.pin');
        Route::delete('/playlists/{playlist}', [PlaylistController::class, 'destroy'])->name('dysa.playlists.destroy');
        Route::post('/playlists/{playlist}/songs', [PlaylistController::class, 'addSong'])->name('dysa.playlists.songs.add');
        Route::delete('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong'])->name('dysa.playlists.songs.remove');
        Route::put('/playlists/{playlist}/reorder', [PlaylistController::class, 'reorderSongs'])->name('dysa.playlists.songs.reorder');

        Route::put('/profile', [ProfileController::class, 'update'])->name('dysa.profile.update');
    });

    Route::post('/auth/login', [AuthController::class, 'login'])->name('dysa.auth.login');
    Route::post('/auth/register', [AuthController::class, 'register'])->name('dysa.auth.register');
    Route::post('/auth/demo', [AuthController::class, 'demo'])->name('dysa.auth.demo');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('dysa.auth.logout');
});
