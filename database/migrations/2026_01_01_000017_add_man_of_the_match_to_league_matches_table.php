<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->string('man_of_the_match')->nullable()->after('scorers_synced');
            $table->foreignId('man_of_the_match_club_id')->nullable()->after('man_of_the_match')->constrained('clubs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('man_of_the_match_club_id');
            $table->dropColumn('man_of_the_match');
        });
    }
};
