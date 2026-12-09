<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LeagueScorer extends Model
{
    protected $fillable = [
        'season',
        'club_id',
        'player_name',
        'goals',
        'assists',
        'penalties',
        'matches_played',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'goals' => 'integer',
            'assists' => 'integer',
            'penalties' => 'integer',
            'matches_played' => 'integer',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->photo_path, '/'));
    }
}
