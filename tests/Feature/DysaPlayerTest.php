<?php

use App\Models\Song;
use Database\Seeders\DysaCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

it('renders the modular DYSA player home page with seeded songs', function () {
    $this->seed(DysaCatalogSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('DYSA')
        ->assertSee('Dynamic Yield Streaming Audio');
});

it('searches songs and artists via dysa search endpoint', function () {
    Cache::flush();
    Http::fake(['*' => Http::response([], 200)]);
    $this->seed(DysaCatalogSeeder::class);

    $this->getJson('/dysa/search?q=Bleachers')
        ->assertOk()
        ->assertJsonCount(1, 'songs')
        ->assertJsonCount(1, 'artists');
});

it('creates, pins, and deletes a playlist', function () {
    $this->seed(DysaCatalogSeeder::class);
    $song = Song::firstOrFail();

    $create = $this->postJson('/dysa/playlists', [
        'name' => 'Chill Night',
        'description' => 'Lagu santai malam hari',
        'song_ids' => [$song->id],
    ])->assertCreated()
        ->assertJsonPath('playlist.name', 'Chill Night');

    $playlistId = $create->json('playlist.id');

    $this->putJson("/dysa/playlists/{$playlistId}", ['toggle_pin' => true])
        ->assertOk()
        ->assertJsonPath('playlist.pinned_order', 1);

    $this->deleteJson("/dysa/playlists/{$playlistId}")
        ->assertOk();

    $this->assertDatabaseMissing('playlists', ['id' => $playlistId]);
});

it('toggles song like and records play history', function () {
    $this->seed(DysaCatalogSeeder::class);
    $song = Song::firstOrFail();

    $this->postJson("/dysa/songs/{$song->id}/like")
        ->assertOk()
        ->assertJsonPath('liked', true);

    $this->postJson("/dysa/songs/{$song->id}/play", ['duration_listened' => 120])
        ->assertOk()
        ->assertJsonPath('play_count', 1);

    $this->assertDatabaseHas('play_histories', [
        'song_id' => $song->id,
        'duration_listened' => 120,
    ]);
});
