<?php

namespace Database\Seeders;

use App\Models\Song;
use App\Services\MusicCatalogService;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DysaCatalogSeeder::class);

        /** @var MusicCatalogService $catalog */
        $catalog = app(MusicCatalogService::class);

        $candidates = $catalog->getTrending(16);

        $popularQueries = [
            'The Weeknd Blinding Lights',
            'Nadhif Basalamah',
            'SZA Kill Bill',
            'Frank Ocean Nights',
            'Tame Impala The Less I Know',
            'LANY Malibu Nights',
            'Arctic Monkeys 505',
            'Bruno Mars',
        ];

        foreach ($popularQueries as $query) {
            if (count($candidates) >= 32) {
                break;
            }

            $itunesTracks = $catalog->searchItunes($query, 3);
            foreach ($itunesTracks as $track) {
                $candidates[] = $track;
            }
        }

        // Replace any previously seeded 30s iTunes preview URLs with full-track resolver markers
        Song::query()
            ->where('file_path', 'like', '%itunes.apple.com%')
            ->get()
            ->each(function (Song $song): void {
                $song->file_path = "pending://{$song->slug}";
                $song->save();
            });

        $targetTotal = 30;
        foreach ($candidates as $track) {
            if (Song::query()->count() >= $targetTotal) {
                break;
            }

            $catalog->persistTrack($track);
        }
    }
}
