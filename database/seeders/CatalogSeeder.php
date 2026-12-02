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

        // Remove any random underground Audius or karaoke/cover tracks
        Song::query()
            ->where('file_path', 'like', '%audius.co%')
            ->orWhere('title', 'like', '%Karaoke%')
            ->orWhere('title', 'like', '%Originally Performed%')
            ->orWhere('artist_name', 'like', '%karaoke%')
            ->delete();

        /** @var MusicCatalogService $catalog */
        $catalog = app(MusicCatalogService::class);

        $popularQueries = [
            'Nadhif Basalamah Bergema Sampai Selamanya',
            'Banda Neira Sampai Jadi Debu',
            'Tulus Hati-Hati di Jalan',
            'Hindia Evaluasi',
            'Bernadya Satu Bulan',
            'James Arthur A Year Ago',
            'Katy Perry The One That Got Away',
            'Taylor Swift Style',
            'Bruno Mars Locked Out of Heaven',
            'The Weeknd Blinding Lights',
            'The Weeknd Die For You',
            'SZA Kill Bill',
            'Frank Ocean Pink + White',
            'Arctic Monkeys 505',
            'Tame Impala The Less I Know The Better',
            'LANY Malibu Nights',
            'Coldplay Sparks',
            'Billie Eilish Birds of a Feather',
            'Sabrina Carpenter Espresso',
            'Daniel Caesar Best Part',
        ];

        foreach ($popularQueries as $query) {
            $results = $catalog->searchItunes($query, 1);
            if (! empty($results[0])) {
                $catalog->persistTrack($results[0]);
            }
        }
    }
}
