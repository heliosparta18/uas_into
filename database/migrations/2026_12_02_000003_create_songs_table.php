<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('songs', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('artist_name');
            $table->string('album_name')->nullable();
            $table->string('genre')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedInteger('duration')->default(0);
            $table->string('file_path');
            $table->string('cover_url')->nullable();
            $table->longText('lrc_lyrics')->nullable();
            $table->boolean('is_explicit')->default(false);
            $table->unsignedBigInteger('play_count')->default(0);
            $table->unsignedSmallInteger('bpm')->nullable();
            $table->timestamps();

            $table->index(['artist_name', 'album_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('songs');
    }
};
