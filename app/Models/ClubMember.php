<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    protected $fillable = [
        'club_id',
        'name',
        'member_type',
        'role',
        'squad_number',
        'nationality',
        'photo_path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'squad_number' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->photo_path, '/'));
    }
}
