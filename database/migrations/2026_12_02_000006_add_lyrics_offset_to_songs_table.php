<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('songs', function (Blueprint $table): void {
            if (! Schema::hasColumn('songs', 'lyrics_offset')) {
                $table->float('lyrics_offset')->default(0)->after('lrc_lyrics');
            }
        });
    }

    public function down(): void
    {
        Schema::table('songs', function (Blueprint $table): void {
            if (Schema::hasColumn('songs', 'lyrics_offset')) {
                $table->dropColumn('lyrics_offset');
            }
        });
    }
};
