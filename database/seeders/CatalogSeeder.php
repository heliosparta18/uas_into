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

        // Remove any random underground Audius, karaoke/cover, or retired catalog tracks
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
            'Banda Neira Yang Patah Tumbuh Yang Hilang Berganti',
            'Alex Crichton Merry Christmas I Miss You',
            'Hindia Evaluasi',
            'James Arthur A Year Ago',
            'Katy Perry The One That Got Away',
            'Taylor Swift Style',
            'Bruno Mars Locked Out of Heaven',
            'The Weeknd Blinding Lights',
            'The Weeknd Die For You',
            'SZA Kill Bill',
            'Frank Ocean Pink + White',
            'Arctic Monkeys 505',
            'Bleachers Isimo',
            'Neck Deep December',
            'Coldplay Sparks',
            'Billie Eilish Birds of a Feather',
            'Cigarettes After Sex Cry',
            'Lana Del Rey Doin Time',
            'Justin Bieber Beauty And A Beat',
            'Charlie Puth We Don\'t Talk Anymore',
            'The Weeknd Timeless Playboi Carti',
        ];

        foreach ($popularQueries as $query) {
            $results = $catalog->searchItunes($query, 1);
            if (! empty($results[0])) {
                $catalog->persistTrack($results[0]);
            }
        }
    }
}
