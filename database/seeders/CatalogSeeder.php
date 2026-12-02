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

        $targetTotal = 30;
        foreach ($candidates as $track) {
            if (Song::query()->count() >= $targetTotal) {
                break;
            }

            if (empty($track['file_url'])) {
                continue;
            }

            $catalog->persistTrack($track);
        }
    }
}
