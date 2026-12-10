<?php

use App\Models\ClubMember;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('club_members', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });

        ClubMember::query()->orderBy('id')->each(function (ClubMember $member): void {
            $member->slug = ClubMember::generateArabicSlug((string) $member->name, $member->id);
            $member->saveQuietly();
        });
    }

    public function down(): void
    {
        Schema::table('club_members', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
