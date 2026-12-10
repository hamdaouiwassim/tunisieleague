<?php

use App\Models\LeagueMatch;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('id');
        });

        LeagueMatch::query()->orderBy('id')->each(function (LeagueMatch $match): void {
            $match->slug = LeagueMatch::generateSlug(
                (int) $match->home_club_id,
                (int) $match->away_club_id,
                (int) $match->round,
                (string) $match->season,
                $match->id
            );
            $match->saveQuietly();
        });
    }

    public function down(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
