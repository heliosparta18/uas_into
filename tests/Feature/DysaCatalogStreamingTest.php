<?php

use App\Models\Song;
use App\Services\MetadataFetcherService;
use App\Services\MusicCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('trending catalog endpoint returns popular itunes tracks', function (): void {
    Cache::flush();

    Http::fake([
        'https://itunes.apple.com/search*' => Http::response([
            'results' => [
                [
                    'trackId' => 777111,
                    'trackName' => 'Bergema Sampai Selamanya',
                    'artistName' => 'Nadhif Basalamah',
                    'collectionName' => 'Single',
                    'primaryGenreName' => 'Pop',
                    'trackTimeMillis' => 230000,
                    'artworkUrl100' => 'https://is1-ssl.mzstatic.com/image/100x100bb.jpg',
                    'previewUrl' => 'https://audio-ssl.itunes.apple.com/preview.m4a',
                    'trackExplicitness' => 'notExplicit',
                ],
            ],
        ]),
    ]);

    $response = $this->getJson('/dysa/catalog/trending');

    $response->assertOk()
        ->assertJsonPath('tracks.0.title', 'Bergema Sampai Selamanya')
        ->assertJsonPath('tracks.0.artist_name', 'Nadhif Basalamah')
        ->assertJsonPath('tracks.0.cover_url', 'https://is1-ssl.mzstatic.com/image/600x600bb.jpg');
});

test('search endpoint merges local songs with itunes tracks', function (): void {
    Cache::flush();

    Http::fake([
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
        ->assertJsonCount(1, 'songs')
        ->assertJsonPath('songs.0.title', 'Blinding Lights')
        ->assertJsonPath('songs.0.cover_url', 'https://is1-ssl.mzstatic.com/image/600x600bb.jpg');
});

test('on demand store endpoint persists online track and returns proxy stream url', function (): void {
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
        'file_url' => 'https://audio-ssl.itunes.apple.com/preview.m4a',
        'cover_url' => 'https://example.com/cover.jpg',
    ]);

    $response->assertCreated()
        ->assertJsonPath('song.title', 'Instant Hit');

    expect($response->json('song.file_url'))->toStartWith(url('/stream/proxy/1'));

    expect(Song::where('title', 'Instant Hit')->exists())->toBeTrue();
});

test('stream proxy endpoint supports http 206 byte range requests on local songs', function (): void {
    $song = Song::create([
        'slug' => 'local-range-test',
        'title' => 'Local Range Test',
        'artist_name' => 'Test Artist',
        'duration' => 200,
        'file_path' => 'audio/please-dont-call.mp3',
    ]);

    $response = $this->withHeaders(['Range' => 'bytes=0-1023'])
        ->get("/stream/proxy/{$song->id}");

    $response->assertStatus(206)
        ->assertHeader('Accept-Ranges', 'bytes')
        ->assertHeader('Access-Control-Allow-Origin', '*');
});

test('artist info endpoint fetches wikipedia bio and deezer profile', function (): void {
    Http::fake([
        'https://id.wikipedia.org/w/api.php*' => Http::response(['query' => ['search' => []]]),
        'https://en.wikipedia.org/w/api.php*' => Http::response([
            'query' => ['search' => [['title' => 'Bleachers (band)']]],
        ]),
        'https://en.wikipedia.org/api/rest_v1/page/summary/*' => Http::response([
            'type' => 'standard',
            'extract' => 'Bleachers is an American indie pop act from New Jersey formed by Jack Antonoff.',
            'description' => 'American indie pop band',
            'originalimage' => ['source' => 'https://example.com/bleachers.jpg'],
        ]),
        'https://api.deezer.com/search/artist*' => Http::response([
            'data' => [['picture_xl' => 'https://example.com/deezer-bleachers.jpg', 'nb_fan' => 420000]],
        ]),
        'https://itunes.apple.com/search*' => Http::response([
            'results' => [['primaryGenreName' => 'Indie Pop']],
        ]),
        '*' => Http::response('', 404),
    ]);

    $response = $this->getJson('/dysa/artist/info?name=Bleachers');

    $response->assertOk()
        ->assertJsonPath('artist.name', 'Bleachers')
        ->assertJsonPath('artist.genre', 'Indie Pop')
        ->assertJsonPath('artist.origin', 'New Jersey, AS');
});

test('lyric candidates endpoint returns duration-matched lrclib versions', function (): void {
    Http::fake([
        'https://lrclib.net/api/search*' => Http::response([
            [
                'id' => 101,
                'trackName' => 'Style',
                'artistName' => 'Taylor Swift',
                'albumName' => '1989',
                'duration' => 231,
                'syncedLyrics' => "[00:05.00] Midnight\n[00:10.00] You come and pick me up",
            ],
            [
                'id' => 102,
                'trackName' => 'Style',
                'artistName' => 'Taylor Swift',
                'albumName' => '1989 (Live)',
                'duration' => 260,
                'syncedLyrics' => '[00:12.00] Midnight live',
            ],
        ]),
    ]);

    $response = $this->getJson('/dysa/lyrics/candidates?title=Style&artist=Taylor+Swift');

    $response->assertOk()
        ->assertJsonCount(2, 'candidates')
        ->assertJsonPath('candidates.0.album_name', '1989');

    $best = app(MetadataFetcherService::class)->fetchBestLrcCandidate('Style', 'Taylor Swift', 230.0);
    expect($best)->not->toBeNull()
        ->and($best['album_name'])->toBe('1989')
        ->and($best['auto_offset'])->toBe(1.0);
});

test('lrclib search rejects mismatched artists and cjk lyrics for english tracks', function (): void {
    Http::fake([
        'https://lrclib.net/api/search*' => Http::response([
            [
                'id' => 201,
                'trackName' => 'Merry Christmas, I Miss You',
                'artistName' => 'Wrong Japanese Artist',
                'albumName' => 'JP Album',
                'duration' => 180,
                'syncedLyrics' => "[00:00.00-1] 作詞 : Mich Ino\n[00:05.00] 日本語",
            ],
            [
                'id' => 202,
                'trackName' => 'Merry Christmas, I Miss You',
                'artistName' => 'Bleachers',
                'albumName' => 'JP Leak',
                'duration' => 176,
                'syncedLyrics' => "[00:00.00-1] 作詞 : Test\n[00:05.00] 歌詞",
            ],
            [
                'id' => 203,
                'trackName' => 'Merry Christmas, I Miss You',
                'artistName' => 'Bleachers',
                'albumName' => 'Gone Now',
                'duration' => 176,
                'syncedLyrics' => '[00:05.00] Merry Christmas, I miss you',
            ],
        ]),
    ]);

    $candidates = app(MetadataFetcherService::class)->searchLrcCandidates('Merry Christmas, I Miss You', 'Bleachers');

    expect($candidates)->toHaveCount(1)
        ->and($candidates[0]['id'])->toBe(203);
});

test('auth register login demo and multi user playlist isolation work', function (): void {
    $reg = $this->postJson('/dysa/auth/register', [
        'name' => 'User Satu',
        'email' => 'satu@dysa.test',
        'password' => 'secret123',
    ]);
    $reg->assertCreated()->assertJsonPath('user.name', 'User Satu');

    $pl = $this->postJson('/dysa/playlists', ['name' => 'Private Mix Satu']);
    $pl->assertCreated();
    $plId = $pl->json('playlist.id');

    $this->postJson('/dysa/auth/logout')->assertOk();

    $this->postJson('/dysa/auth/register', [
        'name' => 'User Dua',
        'email' => 'dua@dysa.test',
        'password' => 'secret123',
    ])->assertCreated();

    $this->deleteJson("/dysa/playlists/{$plId}")->assertForbidden();
});

test('anti karaoke filter blocks karaoke and tribute versions unless searched explicitly', function (): void {
    $svc = app(MusicCatalogService::class);

    expect($svc->isBlockedVersion('Satu Bulan (Originally Performed by Bernadya) [Karaoke Version]', 'karaoke SESH'))->toBeTrue()
        ->and($svc->isBlockedVersion('Satu Bulan', 'Bernadya'))->toBeFalse()
        ->and($svc->isBlockedVersion('Satu Bulan [Karaoke Version]', 'karaoke SESH', 'satu bulan karaoke'))->toBeFalse();
});
