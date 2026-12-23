<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchEvent extends Model
{
    public const EVENT_TYPES = [
        'commentary' => ['label' => 'تعليق مباشر', 'icon' => '🎙️'],
        'goal' => ['label' => 'هدف', 'icon' => '⚽'],
        'own_goal' => ['label' => 'هدف عكسي (في مرماه)', 'icon' => '⚽'],
        'penalty_goal' => ['label' => 'هدف من ضربة جزاء', 'icon' => '⚽'],
        'penalty' => ['label' => 'ضربة جزاء', 'icon' => '🎯'],
        'missed_penalty' => ['label' => 'إضاعة ضربة جزاء', 'icon' => '❌'],
        'chance' => ['label' => 'فرصة خطيرة', 'icon' => '🔥'],
        'yellow_card' => ['label' => 'بطاقة صفراء', 'icon' => '🟨'],
        'red_card' => ['label' => 'بطاقة حمراء', 'icon' => '🟥'],
        'injury' => ['label' => 'إصابة', 'icon' => '🩹'],
        'substitution' => ['label' => 'تبديل', 'icon' => '🔄'],
        'var' => ['label' => 'تقنية الفيديو VAR', 'icon' => '📺'],
        'disallowed_goal' => ['label' => 'هدف ملغى بتقنية الفيديو VAR', 'icon' => '🚫'],
        'disallowed_penalty' => ['label' => 'ضربة جزاء ملغاة بتقنية الفيديو VAR', 'icon' => '🚫'],
    ];

    protected $fillable = [
        'league_match_id',
        'club_id',
        'event_type',
        'minute',
        'added_minute',
        'player_name',
        'assist_player_name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'minute' => 'integer',
            'added_minute' => 'integer',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(LeagueMatch::class, 'league_match_id');
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function typeLabel(): string
    {
        return self::EVENT_TYPES[$this->event_type]['label'] ?? $this->event_type;
    }

    public function typeIcon(): string
    {
        return self::EVENT_TYPES[$this->event_type]['icon'] ?? '•';
    }

    public function displayMinute(bool $withPrime = true): string
    {
        $base = $this->added_minute !== null && $this->added_minute > 0
            ? "{$this->minute} + {$this->added_minute}"
            : (string) $this->minute;

        return $withPrime ? "{$base}'" : $base;
    }
}
