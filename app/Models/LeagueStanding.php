<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeagueStanding extends Model
{
    protected $fillable = [
        'season',
        'club_id',
        'played',
        'won',
        'drawn',
        'lost',
        'gf',
        'ga',
        'points',
        'is_manual',
    ];

    protected function casts(): array
    {
        return [
            'played' => 'integer',
            'won' => 'integer',
            'drawn' => 'integer',
            'lost' => 'integer',
            'gf' => 'integer',
            'ga' => 'integer',
            'points' => 'integer',
            'is_manual' => 'boolean',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }
}
