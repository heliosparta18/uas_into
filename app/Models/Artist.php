<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Artist extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'origin',
        'genre',
        'bio',
        'avatar_url',
        'banner_url',
        'monthly_listeners',
        'is_followed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_listeners' => 'integer',
            'is_followed' => 'boolean',
        ];
    }

    public function songs(): HasMany
    {
        return $this->hasMany(Song::class, 'artist_name', 'name');
    }
}
