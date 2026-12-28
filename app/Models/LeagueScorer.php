<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class LeagueScorer extends Model
{
    protected ?ClubMember $resolvedPlayerProfile = null;

    protected bool $playerProfileResolved = false;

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

    public static function attachPlayerProfiles(Collection $scorers): void
    {
        if ($scorers->isEmpty()) {
            return;
        }

        $clubIds = $scorers->pluck('club_id')->filter()->unique()->values();
        if ($clubIds->isEmpty()) {
            return;
        }

        $profiles = ClubMember::query()
            ->where('member_type', 'player')
            ->whereIn('club_id', $clubIds)
            ->get()
            ->keyBy(fn (ClubMember $m) => $m->club_id . '|' . trim($m->name));

        foreach ($scorers as $scorer) {
            $key = $scorer->club_id . '|' . trim((string) $scorer->player_name);
            $scorer->setPlayerProfile($profiles->get($key));
        }
    }

    public function setPlayerProfile(?ClubMember $profile): void
    {
        $this->resolvedPlayerProfile = $profile;
        $this->playerProfileResolved = true;
    }

    public function playerProfile(): ?ClubMember
    {
        if (! $this->playerProfileResolved) {
            $this->resolvedPlayerProfile = ClubMember::query()
                ->where('member_type', 'player')
                ->where('club_id', $this->club_id)
                ->where('name', trim((string) $this->player_name))
                ->first();
            $this->playerProfileResolved = true;
        }

        return $this->resolvedPlayerProfile;
    }

    public function displayPlayerName(): string
    {
        $profile = $this->playerProfile();

        if ($profile) {
            return $profile->displayName();
        }

        return trim((string) $this->player_name);
    }

    public function photoUrl(): ?string
    {
        if ($this->photo_path) {
            return asset('storage/' . ltrim($this->photo_path, '/'));
        }

        return $this->playerProfile()?->photoUrl();
    }
}
