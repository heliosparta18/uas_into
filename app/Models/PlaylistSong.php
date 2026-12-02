<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PlaylistSong extends Pivot
{
    protected $table = 'playlist_song';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'playlist_id',
        'song_id',
        'position',
        'added_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'added_at' => 'datetime',
        ];
    }
}
