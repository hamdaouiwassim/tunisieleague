<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->string('home_formation', 20)->nullable()->after('stats');
            $table->string('away_formation', 20)->nullable()->after('home_formation');
            $table->json('home_squad')->nullable()->after('away_formation');
            $table->json('away_squad')->nullable()->after('home_squad');
        });
    }

    public function down(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->dropColumn([
                'home_formation',
                'away_formation',
                'home_squad',
                'away_squad',
            ]);
        });
    }
};
