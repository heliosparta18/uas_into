<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Song extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'artist_name',
        'album_name',
        'genre',
        'release_year',
        'duration',
        'file_path',
        'cover_url',
        'lrc_lyrics',
        'lyrics_offset',
        'is_explicit',
        'play_count',
        'bpm',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'release_year' => 'integer',
            'duration' => 'integer',
            'lyrics_offset' => 'float',
            'is_explicit' => 'boolean',
            'play_count' => 'integer',
            'bpm' => 'integer',
        ];
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'playlist_song')
            ->withPivot(['position', 'added_at']);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(LikedSong::class);
    }

    public function playHistories(): HasMany
    {
        return $this->hasMany(PlayHistory::class);
    }
}
