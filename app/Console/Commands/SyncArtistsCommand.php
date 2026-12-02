<?php

namespace App\Console\Commands;

use App\Models\Song;
use App\Services\ArtistInfoService;
use Illuminate\Console\Command;

class SyncArtistsCommand extends Command
{
    protected $signature = 'dysa:sync-artists {--force : Re-fetch even if artist already has a bio}';

    protected $description = 'Sinkronkan biografi, foto profil HD, genre, asal, dan pendengar bulanan seluruh artis dari Wikipedia & Deezer';

    public function handle(ArtistInfoService $artistInfo): int
    {
        $artistNames = Song::query()
            ->select('artist_name')
            ->distinct()
            ->pluck('artist_name')
            ->filter()
            ->values();

        if ($artistNames->isEmpty()) {
            $this->info('Tidak ada artis di tabel songs.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $this->info("Menyinkronkan {$artistNames->count()} artis...");

        foreach ($artistNames as $name) {
            $artist = $artistInfo->fetchAndCacheArtistProfile((string) $name, $force);
            $this->line(" - {$artist->name} [{$artist->genre} · {$artist->origin}]");
        }

        $this->info('Sinkronisasi profil artis selesai.');

        return self::SUCCESS;
    }
}
