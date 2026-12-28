<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ClubMember extends Model
{
    public const STAFF_ROLES = [
        'رئيس النادي',
        'نائب الرئيس',
        'المدير الرياضي',
        'مدير فني',
        'مدرب أول',
        'مدرب مساعد',
        'مدرب حراس',
        'معد بدني',
        'طبيب الفريق',
        'مكلف بالإعلام',
    ];

    public const PLAYER_ROLES = [
        'حارس مرمى',
        'مدافع',
        'ظهير أيمن',
        'ظهير أيسر',
        'وسط ميدان',
        'وسط دفاعي',
        'صانع ألعاب',
        'جناح أيمن',
        'جناح أيسر',
        'مهاجم',
    ];

    public const ENGLISH_POSITIONS = [
        'Goalkeeper',
        'Defender',
        'Right Back',
        'Left Back',
        'Defensive Midfielder',
        'Midfielder',
        'Attacking Midfielder',
        'Right Winger',
        'Left Winger',
        'Forward',
    ];

    public const ROLE_EN_MAP = [
        'حارس مرمى' => 'Goalkeeper',
        'مدافع' => 'Defender',
        'ظهير أيمن' => 'Right Back',
        'ظهير أيسر' => 'Left Back',
        'وسط دفاعي' => 'Defensive Midfielder',
        'وسط ميدان' => 'Midfielder',
        'صانع ألعاب' => 'Attacking Midfielder',
        'جناح أيمن' => 'Right Winger',
        'جناح أيسر' => 'Left Winger',
        'مهاجم' => 'Forward',
    ];

    public const ROLE_CODE_MAP = [
        'goalkeeper' => 'GK',
        'defender' => 'DEF',
        'center back' => 'CB',
        'centre back' => 'CB',
        'right back' => 'RB',
        'left back' => 'LB',
        'defensive midfielder' => 'CDM',
        'midfielder' => 'MID',
        'central midfielder' => 'CM',
        'attacking midfielder' => 'CAM',
        'right winger' => 'RW',
        'left winger' => 'LW',
        'winger' => 'WG',
        'forward' => 'FWD',
        'striker' => 'ST',
    ];

    public function displayRoleEn(): ?string
    {
        if (filled($this->role_en)) {
            return trim((string) $this->role_en);
        }

        return self::ROLE_EN_MAP[trim((string) $this->role)] ?? null;
    }

    public function displayRoleCode(): ?string
    {
        $roleEn = $this->displayRoleEn();
        if (! filled($roleEn)) {
            return null;
        }

        $normalized = mb_strtolower(trim($roleEn));

        return self::ROLE_CODE_MAP[$normalized] ?? $roleEn;
    }

    public static function allRoles(): array
    {
        return array_merge(self::STAFF_ROLES, self::PLAYER_ROLES);
    }

    public function positionOrder(): int
    {
        $order = [
            'حارس مرمى' => 1,
            'مدافع' => 2,
            'ظهير أيمن' => 3,
            'ظهير أيسر' => 4,
            'وسط دفاعي' => 5,
            'وسط ميدان' => 6,
            'صانع ألعاب' => 7,
            'جناح أيمن' => 8,
            'جناح أيسر' => 9,
            'مهاجم' => 10,
        ];

        return $order[$this->role] ?? 99;
    }

    public function matchMinutesPlayed(LeagueMatch $match, bool $isStarter, bool $subbedIn, bool $played): int
    {
        if (! $played) {
            return 0;
        }

        $playerName = trim($this->name);
        $endMinute = $match->status === 'live'
            ? min(90, max(1, (int) ($match->currentMinute() ?? 1)))
            : 90;

        $subOutMinute = null;
        $subInMinute = null;
        $redMinute = null;

        foreach ($match->events as $ev) {
            $evMinute = (int) ($ev->minute ?? 0);
            if ($evMinute <= 0) {
                continue;
            }

            if ($ev->event_type === 'substitution' && $ev->player_name) {
                if (str_contains($ev->player_name, "خروج: {$playerName}")) {
                    $subOutMinute = $subOutMinute === null ? $evMinute : min($subOutMinute, $evMinute);
                }
                if (str_contains($ev->player_name, "دخول: {$playerName}")) {
                    $subInMinute = $subInMinute === null ? $evMinute : min($subInMinute, $evMinute);
                }
            } elseif ($ev->event_type === 'red_card' && trim((string) $ev->player_name) === $playerName) {
                $redMinute = $redMinute === null ? $evMinute : min($redMinute, $evMinute);
            }
        }

        $leaveMinute = $endMinute;
        if ($subOutMinute !== null) {
            $leaveMinute = min($leaveMinute, $subOutMinute);
        }
        if ($redMinute !== null) {
            $leaveMinute = min($leaveMinute, $redMinute);
        }

        if ($isStarter) {
            return max(1, $leaveMinute);
        }

        if ($subbedIn && $subInMinute !== null) {
            return max(1, $leaveMinute - min($leaveMinute, $subInMinute));
        }

        return max(1, $leaveMinute);
    }

    public function positionGroup(): string
    {
        $pos = $this->positionOrder();

        return match (true) {
            $pos === 1 => 'gk',
            $pos >= 2 && $pos <= 4 => 'defenders',
            $pos >= 5 && $pos <= 7 => 'midfielders',
            $pos >= 8 && $pos <= 10 => 'forwards',
            default => 'other',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function positionGroupLabels(): array
    {
        return [
            'gk' => 'حراس المرمى',
            'defenders' => 'المدافعون',
            'midfielders' => 'وسط الميدان',
            'forwards' => 'المهاجمون',
            'other' => 'لاعبون آخرون',
        ];
    }

    public function nationalityFlag(): ?string
    {
        $nat = mb_strtolower(trim((string) $this->nationality));
        if ($nat === '') {
            return null;
        }

        $flags = [
            'تونس' => '🇹🇳', 'تونسي' => '🇹🇳', 'تونسية' => '🇹🇳', 'tunisia' => '🇹🇳', 'tunisie' => '🇹🇳', 'tn' => '🇹🇳',
            'الجزائر' => '🇩🇿', 'جزائري' => '🇩🇿', 'algeria' => '🇩🇿', 'algérie' => '🇩🇿', 'dz' => '🇩🇿',
            'المغرب' => '🇲🇦', 'مغربي' => '🇲🇦', 'morocco' => '🇲🇦', 'maroc' => '🇲🇦', 'ma' => '🇲🇦',
            'ليبيا' => '🇱🇾', 'ليبي' => '🇱🇾', 'libya' => '🇱🇾', 'libye' => '🇱🇾', 'ly' => '🇱🇾',
            'مصر' => '🇪🇬', 'مصري' => '🇪🇬', 'egypt' => '🇪🇬', 'égypte' => '🇪🇬', 'eg' => '🇪🇬',
            'السودان' => '🇸🇩', 'سوداني' => '🇸🇩', 'sudan' => '🇸🇩',
            'موريتانيا' => '🇲🇷', 'موريتاني' => '🇲🇷', 'mauritania' => '🇲🇷', 'mauritanie' => '🇲🇷',
            'نيجيريا' => '🇳🇬', 'نيجيري' => '🇳🇬', 'nigeria' => '🇳🇬',
            'ساحل العاج' => '🇨🇮', 'كوت ديفوار' => '🇨🇮', 'إيفواري' => '🇨🇮', 'ivory coast' => '🇨🇮', "côte d'ivoire" => '🇨🇮',
            'السنغال' => '🇸🇳', 'سنغالي' => '🇸🇳', 'senegal' => '🇸🇳', 'sénégal' => '🇸🇳',
            'مالي' => '🇲🇱', 'مالي الجنسية' => '🇲🇱', 'mali' => '🇲🇱',
            'الكاميرون' => '🇨🇲', 'كاميروني' => '🇨🇲', 'cameroon' => '🇨🇲', 'cameroun' => '🇨🇲',
            'غانا' => '🇬🇭', 'غاني' => '🇬🇭', 'ghana' => '🇬🇭',
            'بوركينا فاسو' => '🇧🇫', 'burkina faso' => '🇧🇫',
            'غينيا' => '🇬🇳', 'غيني' => '🇬🇳', 'guinea' => '🇬🇳', 'guinée' => '🇬🇳',
            'الكونغو' => '🇨🇬', 'جمهورية الكونغو' => '🇨🇬', 'الكونغو الديمقراطية' => '🇨🇩', 'congo' => '🇨🇩', 'dr congo' => '🇨🇩',
            'جنوب أفريقيا' => '🇿🇦', 'south africa' => '🇿🇦',
            'توغو' => '🇹🇬', 'togo' => '🇹🇬',
            'بنين' => '🇧🇯', 'benin' => '🇧🇯',
            'الغابون' => '🇬🇦', 'gabon' => '🇬🇦',
            'فرنسا' => '🇫🇷', 'فرنسي' => '🇫🇷', 'france' => '🇫🇷', 'fr' => '🇫🇷',
            'البرازيل' => '🇧🇷', 'برازيلي' => '🇧🇷', 'brazil' => '🇧🇷', 'brésil' => '🇧🇷',
            'الأرجنتين' => '🇦🇷', 'أرجنتيني' => '🇦🇷', 'argentina' => '🇦🇷',
            'البرتغال' => '🇵🇹', 'portugal' => '🇵🇹',
            'إسبانيا' => '🇪🇸', 'spain' => '🇪🇸', 'espagne' => '🇪🇸',
            'إيطاليا' => '🇮🇹', 'italy' => '🇮🇹', 'italie' => '🇮🇹',
            'ألمانيا' => '🇩🇪', 'germany' => '🇩🇪', 'allemagne' => '🇩🇪',
            'إنجلترا' => '🏴󠁧󠁢󠁥󠁮󠁧󠁿', 'england' => '🏴󠁧󠁢󠁥󠁮󠁧󠁿',
            'بلجيكا' => '🇧🇪', 'belgium' => '🇧🇪', 'belgique' => '🇧🇪',
            'هولندا' => '🇳🇱', 'netherlands' => '🇳🇱', 'pays-bas' => '🇳🇱',
            'سويسرا' => '🇨🇭', 'switzerland' => '🇨🇭', 'suisse' => '🇨🇭',
            'تركيا' => '🇹🇷', 'turkey' => '🇹🇷', 'turquie' => '🇹🇷',
            'السعودية' => '🇸🇦', 'saudi arabia' => '🇸🇦',
            'قطر' => '🇶🇦', 'qatar' => '🇶🇦',
            'الإمارات' => '🇦🇪', 'uae' => '🇦🇪',
        ];

        return $flags[$nat] ?? null;
    }

    protected $fillable = [
        'club_id',
        'name',
        'name_en',
        'slug',
        'member_type',
        'role',
        'role_en',
        'squad_number',
        'nationality',
        'birth_date',
        'market_value',
        'photo_path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'squad_number' => 'integer',
            'birth_date' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    protected static function booted(): void
    {
        static::saving(function (ClubMember $member): void {
            $shouldRegenerate = blank($member->slug)
                || ($member->isDirty('name') && ! $member->isDirty('slug'));

            if ($shouldRegenerate) {
                $member->slug = static::generateArabicSlug((string) $member->name, $member->id);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $member = $this->where('slug', $value)->first();
        if ($member) {
            return $member;
        }

        if (ctype_digit((string) $value)) {
            return $this->where('id', (int) $value)->first();
        }

        return null;
    }

    public static function generateArabicSlug(string $name, ?int $ignoreId = null): string
    {
        // Strip Arabic diacritics (tashkeel) and tatweel
        $cleaned = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $name) ?? $name;
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $cleaned) ?? '';
        $slug = trim($slug, '-');
        $slug = mb_strtolower($slug, 'UTF-8');

        if (mb_strlen($slug, 'UTF-8') > 150) {
            $slug = trim(mb_substr($slug, 0, 150, 'UTF-8'), '-');
        }

        if ($slug === '') {
            $slug = 'لاعب-' . strtolower(substr(md5($name . microtime(true)), 0, 6));
        }

        $base = $slug;
        $counter = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function isForeignPlayer(): bool
    {
        $nat = mb_strtolower(trim((string) $this->nationality));
        if ($nat === '') {
            return false;
        }

        return ! in_array($nat, ['تونس', 'تونسي', 'تونسية', 'tunisia', 'tunisian', 'tn'], true);
    }

    public function displayName(): string
    {
        if ($this->isForeignPlayer() && filled($this->name_en)) {
            return trim((string) $this->name_en);
        }

        return $this->name;
    }

    public function newsArticles(): HasMany
    {
        return $this->hasMany(NewsArticle::class, 'club_member_id')
            ->orderByDesc('published_at');
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->photo_path, '/'));
    }
}
