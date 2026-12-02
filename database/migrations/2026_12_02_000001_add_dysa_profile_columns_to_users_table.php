<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'avatar_url')) {
                $table->string('avatar_url')->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'bio')) {
                $table->text('bio')->nullable()->after('avatar_url');
            }
            if (! Schema::hasColumn('users', 'accent_theme')) {
                $table->string('accent_theme', 32)->default('#22C55E')->after('bio');
            }
            if (! Schema::hasColumn('users', 'audio_settings')) {
                $table->json('audio_settings')->nullable()->after('accent_theme');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columns = array_filter(['avatar_url', 'bio', 'accent_theme', 'audio_settings'], fn (string $c): bool => Schema::hasColumn('users', $c));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
