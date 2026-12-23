<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Competition extends Model
{
    public const TYPES = [
        'league' => 'دوري',
        'cup' => 'كأس',
        'continental' => 'مسابقة قارية',
    ];

    public const FORMATS = [
        'league' => 'دوري (نقاط)',
        'groups' => 'نظام المجموعات',
        'knockout' => 'خروج المغلوب (نظام المنتصر)',
        'groups_knockout' => 'مجموعات + خروج المغلوب',
    ];

    protected $fillable = [
        'key',
        'slug',
        'name',
        'short_name',
        'type',
        'format',
        'teams_count',
        'groups_count',
        'qualifiers_per_group',
        'rounds_count',
        'home_and_away',
        'points_win',
        'points_draw',
        'logo_path',
        'affects_standings',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'teams_count' => 'integer',
            'groups_count' => 'integer',
            'qualifiers_per_group' => 'integer',
            'rounds_count' => 'integer',
            'home_and_away' => 'boolean',
            'points_win' => 'integer',
            'points_draw' => 'integer',
            'affects_standings' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    private static ?array $cachedCatalog = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::clearCache());
        static::deleted(fn () => self::clearCache());
    }

    public static function clearCache(): void
    {
        self::$cachedCatalog = null;
    }

    public function matches(): HasMany
    {
        return $this->hasMany(LeagueMatch::class, 'competition', 'key');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function formatLabel(): string
    {
        return self::FORMATS[$this->format ?? 'league'] ?? ($this->format ?? 'league');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'http://') || str_starts_with($this->logo_path, 'https://')) {
            return $this->logo_path;
        }

        if (str_starts_with($this->logo_path, 'images/')) {
            return asset($this->logo_path);
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    /**
     * Return competitions keyed by `key`, falling back to LeagueMatch::COMPETITIONS if DB is empty/unavailable.
     *
     * @return array<string, array{label: string, short: string, slug: string, type: string, affects_standings: bool, is_active: bool}>
     */
    public static function catalog(bool $onlyActive = false): array
    {
        if (self::$cachedCatalog === null) {
            try {
                if (Schema::hasTable('competitions')) {
                    $rows = static::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get();

                    if ($rows->isNotEmpty()) {
                        $map = [];
                        foreach ($rows as $row) {
                            $map[$row->key] = [
                                'label' => $row->name,
                                'short' => $row->short_name,
                                'slug' => $row->slug,
                                'type' => $row->type,
                                'format' => $row->format ?? 'league',
                                'format_label' => $row->formatLabel(),
                                'teams_count' => $row->teams_count,
                                'groups_count' => $row->groups_count,
                                'qualifiers_per_group' => $row->qualifiers_per_group,
                                'rounds_count' => $row->rounds_count,
                                'home_and_away' => (bool) $row->home_and_away,
                                'affects_standings' => (bool) $row->affects_standings,
                                'is_active' => (bool) $row->is_active,
                            ];
                        }
                        self::$cachedCatalog = $map;
                    }
                }
            } catch (\Throwable) {
                // Fall back to static defaults when DB is unavailable (e.g. early boot).
            }

            if (self::$cachedCatalog === null) {
                $fallback = [];
                foreach (LeagueMatch::COMPETITIONS as $key => $meta) {
                    $fallback[$key] = [
                        'label' => $meta['label'],
                        'short' => $meta['short'],
                        'slug' => $meta['slug'],
                        'type' => $key === 'ligue_1' ? 'league' : ($key === 'tunisian_cup' ? 'cup' : 'continental'),
                        'affects_standings' => $key === 'ligue_1',
                        'is_active' => true,
                    ];
                }
                self::$cachedCatalog = $fallback;
            }
        }

        if (! $onlyActive) {
            return self::$cachedCatalog;
        }

        return array_filter(self::$cachedCatalog, fn (array $item) => $item['is_active']);
    }
}
