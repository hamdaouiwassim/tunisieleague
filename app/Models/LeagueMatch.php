<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeagueMatch extends Model
{
    use HasTranslations;

    protected $fillable = [
        'season',
        'round',
        'home_club_id',
        'away_club_id',
        'home_score',
        'away_score',
        'status',
        'match_phase',
        'minute',
        'period_started_at',
        'venue',
        'scorers',
        'stats',
        'kickoff_at',
    ];

    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'minute' => 'integer',
            'period_started_at' => 'datetime',
            'venue' => 'array',
            'scorers' => 'array',
            'stats' => 'array',
            'kickoff_at' => 'datetime',
        ];
    }

    public function homeClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'home_club_id');
    }

    public function awayClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'away_club_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class, 'league_match_id')
            ->orderByDesc('minute')
            ->orderByDesc('id');
    }

    public function currentMinute(): ?int
    {
        if ($this->status !== 'live') {
            return $this->minute;
        }

        if ($this->match_phase === 'halftime') {
            return 45;
        }

        if ($this->period_started_at) {
            $elapsedMinutes = max(0, (int) floor($this->period_started_at->diffInSeconds(now()) / 60));

            if ($this->match_phase === 'second_half') {
                return 46 + $elapsedMinutes;
            }

            return 1 + $elapsedMinutes;
        }

        return $this->minute ?? 1;
    }
}
