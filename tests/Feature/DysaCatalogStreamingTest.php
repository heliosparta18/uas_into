<?php

use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('trending catalog endpoint returns mapped audius tracks', function (): void {
    Cache::flush();

    Http::fake([
        'https://discoveryprovider.audius.co/v1/tracks/trending*' => Http::response([
            'data' => [
                [
                    'id' => 'aud-123',
                    'title' => 'Midnight Glass',
                    'duration' => 210,
                    'genre' => 'Electronic',
                    'mood' => 'Chill',
                    'play_count' => 9500,
                    'user' => ['name' => 'DYSA Artist'],
                    'artwork' => ['480x480' => 'https://example.com/art-480.jpg'],
                ],
            ],
        ]),
    ]);

    $response = $this->getJson('/dysa/catalog/trending');

    $response->assertOk()
        ->assertJsonPath('tracks.0.external_id', 'audius:aud-123')
        ->assertJsonPath('tracks.0.title', 'Midnight Glass')
        ->assertJsonPath('tracks.0.artist_name', 'DYSA Artist')
        ->assertJsonPath('tracks.0.file_url', 'https://discoveryprovider.audius.co/v1/tracks/aud-123/stream?app_name=DYSA');
});

test('search endpoint merges local songs with audius and itunes tracks', function (): void {
    Cache::flush();

    Http::fake([
        'https://discoveryprovider.audius.co/v1/tracks/search*' => Http::response([
            'data' => [
                [
                    'id' => 'aud-999',
                    'title' => 'Starlight Stream',
                    'duration' => 195,
                    'genre' => 'Synthwave',
                    'user' => ['name' => 'Neon Echo'],
                    'artwork' => ['480x480' => 'https://example.com/neon.jpg'],
                ],
            ],
        ]),
        'https://itunes.apple.com/search*' => Http::response([
            'results' => [
                [
                    'trackId' => 555123,
                    'trackName' => 'Blinding Lights',
                    'artistName' => 'The Weeknd',
                    'collectionName' => 'After Hours',
                    'primaryGenreName' => 'Pop',
                    'trackTimeMillis' => 200000,
                    'artworkUrl100' => 'https://is1-ssl.mzstatic.com/image/100x100bb.jpg',
                    'previewUrl' => 'https://audio-ssl.itunes.apple.com/preview.m4a',
                    'trackExplicitness' => 'notExplicit',
                ],
            ],
        ]),
    ]);

    $response = $this->getJson('/dysa/search?q=lights');

    $response->assertOk()
        ->assertJsonCount(2, 'songs')
        ->assertJsonPath('songs.0.title', 'Starlight Stream')
        ->assertJsonPath('songs.1.title', 'Blinding Lights')
        ->assertJsonPath('songs.1.cover_url', 'https://is1-ssl.mzstatic.com/image/600x600bb.jpg');
});

test('on demand store endpoint persists online track and fetches lyrics', function (): void {
    Http::fake([
        'https://lrclib.net/api/get*' => Http::response([
            'syncedLyrics' => "[00:01.00] Hello streaming world\n[00:05.00] Instant playback",
        ]),
        '*' => Http::response('', 404),
    ]);

    $response = $this->postJson('/dysa/songs/on-demand', [
        'title' => 'Instant Hit',
        'artist_name' => 'Stream Star',
        'album_name' => 'Single',
        'genre' => 'Pop',
        'duration' => 180,
        'file_url' => 'https://discoveryprovider.audius.co/v1/tracks/abc/stream?app_name=DYSA',
        'cover_url' => 'https://example.com/cover.jpg',
    ]);

    $response->assertCreated()
        ->assertJsonPath('song.title', 'Instant Hit')
        ->assertJsonPath('song.file_url', url('/stream/song/1'));

    expect(Song::where('title', 'Instant Hit')->exists())->toBeTrue();
});

test('stream endpoint supports http 206 byte range requests on local songs', function (): void {
    $song = Song::create([
        'slug' => 'local-range-test',
        'title' => 'Local Range Test',
        'artist_name' => 'Test Artist',
        'duration' => 200,
        'file_path' => 'audio/please-dont-call.mp3',
    ]);

    $response = $this->withHeaders(['Range' => 'bytes=0-1023'])
        ->get("/stream/song/{$song->id}");

    $response->assertStatus(206)
        ->assertHeader('Accept-Ranges', 'bytes')
        ->assertHeader('Access-Control-Allow-Origin', '*');
});
