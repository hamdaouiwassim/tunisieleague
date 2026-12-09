<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transfer extends Model
{
    use HasTranslations;

    protected $fillable = [
        'player_name',
        'position',
        'from_club_id',
        'from_club_external',
        'to_club_id',
        'to_club_external',
        'transfer_type',
        'fee_display',
        'status',
        'summary',
        'announced_at',
    ];

    protected function casts(): array
    {
        return [
            'player_name' => 'array',
            'from_club_external' => 'array',
            'to_club_external' => 'array',
            'fee_display' => 'array',
            'summary' => 'array',
            'announced_at' => 'datetime',
        ];
    }

    public function fromClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'from_club_id');
    }

    public function toClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'to_club_id');
    }

    public function fromClubName(?string $locale = null): string
    {
        return $this->fromClub
            ? $this->fromClub->translate('name', $locale)
            : $this->translate('from_club_external', $locale);
    }

    public function toClubName(?string $locale = null): string
    {
        return $this->toClub
            ? $this->toClub->translate('name', $locale)
            : $this->translate('to_club_external', $locale);
    }
}
