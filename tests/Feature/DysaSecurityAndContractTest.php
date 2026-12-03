<?php

use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Services\FullTrackResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('unauthenticated guest gets 401 on all mutating endpoints', function (): void {
    $song = Song::create([
        'slug' => 'guest-test-song',
        'title' => 'Guest Test',
        'artist_name' => 'Artist',
        'duration' => 180,
        'file_path' => 'audio/please-dont-call.mp3',
    ]);

    $artist = Artist::create(['name' => 'Artist']);

    $this->postJson('/dysa/playlists', ['name' => 'Hack'])->assertUnauthorized();
    $this->putJson('/dysa/profile', ['name' => 'Hacked'])->assertUnauthorized();
    $this->putJson("/dysa/songs/{$song->id}", ['title' => 'Hacked'])->assertUnauthorized();
    $this->postJson("/dysa/songs/{$song->id}/like")->assertUnauthorized();
    $this->postJson("/dysa/artists/{$artist->id}/follow")->assertUnauthorized();
});

test('user cannot modify another users playlist or uploaded song', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $playlist = Playlist::create([
        'user_id' => $userA->id,
        'name' => 'User A Playlist',
        'is_public' => true,
    ]);

    $song = Song::create([
        'slug' => 'user-a-upload',
        'title' => 'User A Track',
        'artist_name' => 'User A',
        'duration' => 200,
        'file_path' => 'audio/please-dont-call.mp3',
        'uploaded_by' => $userA->id,
    ]);

    $this->actingAs($userB)->putJson("/dysa/playlists/{$playlist->id}", ['name' => 'Stolen'])->assertForbidden();
    $this->actingAs($userB)->deleteJson("/dysa/playlists/{$playlist->id}")->assertForbidden();
    $this->actingAs($userB)->postJson("/dysa/playlists/{$playlist->id}/songs", ['song_id' => $song->id])->assertForbidden();
    $this->actingAs($userB)->putJson("/dysa/songs/{$song->id}", ['title' => 'Tampered'])->assertForbidden();
});

test('path traversal in file_url and invalid cover_url are rejected', function (): void {
    $user = User::factory()->create();

    $this->postJson('/dysa/songs/on-demand', [
        'title' => 'Env Probe',
        'artist_name' => 'Attacker',
        'file_url' => '../.env',
    ])->assertUnprocessable();

    $traversalSong = Song::create([
        'slug' => 'traversal-song',
        'title' => 'Traversal',
        'artist_name' => 'Tester',
        'duration' => 100,
        'file_path' => '../.env',
        'uploaded_by' => $user->id,
    ]);

    expect(app(FullTrackResolverService::class)->findLocalFile($traversalSong))->toBeNull();
    $this->get("/stream/proxy/{$traversalSong->id}")->assertStatus(502);

    $this->actingAs($user)->putJson("/dysa/songs/{$traversalSong->id}", [
        'cover_url' => 'javascript:alert(1)',
    ])->assertUnprocessable();
});

test('search and playlist endpoints match blade and js dom contract', function (): void {
    Cache::flush();
    Http::fake(['*' => Http::response([], 200)]);

    $user = User::factory()->create();
    $song = Song::create([
        'slug' => 'contract-song',
        'title' => 'Contract Song',
        'artist_name' => 'Contract Artist',
        'album_name' => 'Contract Album',
        'duration' => 210,
        'file_path' => 'audio/please-dont-call.mp3',
    ]);
    Artist::create(['name' => 'Contract Artist', 'genre' => 'Indie']);

    $plRes = $this->actingAs($user)->postJson('/dysa/playlists', [
        'name' => 'Contract Playlist',
        'song_ids' => [$song->id],
    ])->assertCreated();

    expect($plRes->json('playlist'))->toHaveKeys(['id', 'name', 'description', 'cover_url', 'share_token', 'pinned_order', 'song_ids']);

    $searchRes = $this->getJson('/dysa/search?q=Contract')->assertOk();
    expect($searchRes->json())->toHaveKeys(['songs', 'artists', 'playlists', 'albums'])
        ->and($searchRes->json('songs.0.title'))->toBe('Contract Song')
        ->and($searchRes->json('playlists.0.name'))->toBe('Contract Playlist');
});
