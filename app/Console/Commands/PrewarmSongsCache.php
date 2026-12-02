<?php

namespace App\Console\Commands;

use App\Models\Song;
use App\Services\FullTrackResolverService;
use Illuminate\Console\Command;

class PrewarmSongsCache extends Command
{
    protected $signature = 'dysa:prewarm-cache {--limit=20 : Maksimal jumlah lagu yang di-cache}';

    protected $description = 'Pre-warm cache audio full-track lokal untuk lagu katalog yang belum terunduh';

    public function handle(FullTrackResolverService $resolver): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $uncached = Song::query()
            ->orderBy('id')
            ->get()
            ->filter(fn (Song $song): bool => $resolver->findLocalFile($song) === null)
            ->take($limit)
            ->values();

        if ($uncached->isEmpty()) {
            $this->info('Seluruh lagu katalog sudah ter-cache lokal.');

            return self::SUCCESS;
        }

        $this->info("Mengunduh {$uncached->count()} lagu full-track ke cache lokal...");
        $bar = $this->output->createProgressBar($uncached->count());
        $bar->start();

        $ok = 0;
        foreach ($uncached as $song) {
            $res = $resolver->resolve($song);
            if ($res['type'] === 'local') {
                $ok++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Selesai: {$ok}/{$uncached->count()} lagu berhasil di-cache.");

        return self::SUCCESS;
    }
}
