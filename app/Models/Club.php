<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Club extends Model
{
    use HasTranslations;

    protected $fillable = [
        'slug',
        'short_name',
        'name',
        'city',
        'stadium',
        'primary_color',
        'secondary_color',
        'founded_year',
        'titles_count',
        'is_foreign',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'city' => 'array',
            'stadium' => 'array',
            'founded_year' => 'integer',
            'titles_count' => 'integer',
            'is_foreign' => 'boolean',
        ];
    }

    public function scopeDomestic($query)
    {
        return $query->where('is_foreign', false);
    }

    public function newsArticles(): HasMany
    {
        return $this->hasMany(NewsArticle::class);
    }

    public function homeMatches(): HasMany
    {
        return $this->hasMany(LeagueMatch::class, 'home_club_id');
    }

    public function awayMatches(): HasMany
    {
        return $this->hasMany(LeagueMatch::class, 'away_club_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'to_club_id');
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'from_club_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClubMember::class)->orderBy('sort_order')->orderBy('id');
    }

    public function staff(): HasMany
    {
        return $this->members()->where('member_type', 'staff');
    }

    public function coachChanges(): HasMany
    {
        return $this->hasMany(ClubCoachChange::class)
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    public function players(): HasMany
    {
        return $this->members()
            ->where('member_type', 'player')
            ->orderByRaw("CASE role
                WHEN 'حارس مرمى' THEN 1
                WHEN 'مدافع' THEN 2
                WHEN 'ظهير أيمن' THEN 3
                WHEN 'ظهير أيسر' THEN 4
                WHEN 'وسط دفاعي' THEN 5
                WHEN 'وسط ميدان' THEN 6
                WHEN 'صانع ألعاب' THEN 7
                WHEN 'جناح أيمن' THEN 8
                WHEN 'جناح أيسر' THEN 9
                WHEN 'مهاجم' THEN 10
                ELSE 99 END")
            ->orderByRaw('COALESCE(squad_number, 9999)')
            ->orderBy('name');
    }

    public function scorers(): HasMany
    {
        return $this->hasMany(LeagueScorer::class)->orderByDesc('goals');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'images/')) {
            return asset($this->logo_path);
        }

        return asset('storage/' . ltrim($this->logo_path, '/'));
    }
}
