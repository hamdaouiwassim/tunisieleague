<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class NewsArticle extends Model
{
    use HasTranslations;

    protected $fillable = [
        'slug',
        'category',
        'title',
        'excerpt',
        'body',
        'club_id',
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

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function thumbnailUrl(): ?string
    {
        if (! $this->thumbnail_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->thumbnail_path, '/'));
    }
}
