<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class NewsArticle extends Model
{
    use HasTranslations;

    public const STATUSES = ['published', 'draft'];

    public const WORDS_PER_MINUTE = 200;

    protected $fillable = [
        'slug',
        'category',
        'status',
        'title',
        'excerpt',
        'body',
        'club_id',
        'league_match_id',
        'club_member_id',
        'competition',
        'thumbnail_path',
        'author_name',
        'is_featured',
        'reading_minutes',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'excerpt' => 'array',
            'body' => 'array',
            'is_featured' => 'boolean',
            'reading_minutes' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return ($this->status ?? 'published') === 'published';
    }

    public static function countWords(string $htmlOrText): int
    {
        $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($htmlOrText), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        if ($plain === '') {
            return 0;
        }

        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);

        return is_array($words) ? count($words) : 0;
    }

    public static function calculateReadingMinutes(string $htmlOrText): int
    {
        $wordCount = static::countWords($htmlOrText);

        return max(1, (int) ceil($wordCount / static::WORDS_PER_MINUTE));
    }

    public static function generateArabicSlug(string $title, ?int $ignoreId = null): string
    {
        // Strip Arabic diacritics (tashkeel) and tatweel
        $cleaned = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $title) ?? $title;
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $cleaned) ?? '';
        $slug = trim($slug, '-');
        $slug = mb_strtolower($slug, 'UTF-8');

        if (mb_strlen($slug, 'UTF-8') > 150) {
            $slug = trim(mb_substr($slug, 0, 150, 'UTF-8'), '-');
        }

        if ($slug === '') {
            $slug = 'خبر-' . now()->format('Ymd') . '-' . strtolower(substr(md5($title . microtime(true)), 0, 6));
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

    public function leagueMatch(): BelongsTo
    {
        return $this->belongsTo(LeagueMatch::class, 'league_match_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(ClubMember::class, 'club_member_id');
    }

    public function competitionModel(): BelongsTo
    {
        return $this->belongsTo(Competition::class, 'competition', 'key');
    }

    public function competitionLabel(): ?string
    {
        if (! $this->competition) {
            return null;
        }

        $catalog = LeagueMatch::competitionsMap();

        return $catalog[$this->competition]['label'] ?? null;
    }

    public function competitionSlug(): ?string
    {
        if (! $this->competition) {
            return null;
        }

        $catalog = LeagueMatch::competitionsMap();

        return $catalog[$this->competition]['slug'] ?? null;
    }

    public function thumbnailUrl(): ?string
    {
        if (! $this->thumbnail_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->thumbnail_path, '/'));
    }
}
