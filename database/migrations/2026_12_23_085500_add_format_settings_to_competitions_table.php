<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->string('format', 32)->default('league')->after('type');
            $table->unsignedSmallInteger('teams_count')->nullable()->after('format');
            $table->unsignedSmallInteger('groups_count')->nullable()->after('teams_count');
            $table->unsignedSmallInteger('qualifiers_per_group')->nullable()->after('groups_count');
            $table->unsignedSmallInteger('rounds_count')->nullable()->after('qualifiers_per_group');
            $table->boolean('home_and_away')->default(true)->after('rounds_count');
            $table->unsignedTinyInteger('points_win')->default(3)->after('home_and_away');
            $table->unsignedTinyInteger('points_draw')->default(1)->after('points_win');
        });

        DB::table('competitions')->where('key', 'ligue_1')->update([
            'format' => 'league',
            'teams_count' => 16,
            'groups_count' => null,
            'qualifiers_per_group' => null,
            'rounds_count' => 30,
            'home_and_away' => true,
            'points_win' => 3,
            'points_draw' => 1,
        ]);

        DB::table('competitions')->whereIn('key', ['caf_champions_league', 'caf_confederation_cup'])->update([
            'format' => 'groups_knockout',
            'teams_count' => 16,
            'groups_count' => 4,
            'qualifiers_per_group' => 2,
            'rounds_count' => 6,
            'home_and_away' => true,
            'points_win' => 3,
            'points_draw' => 1,
        ]);

        DB::table('competitions')->where('key', 'tunisian_cup')->update([
            'format' => 'knockout',
            'teams_count' => null,
            'groups_count' => null,
            'qualifiers_per_group' => null,
            'rounds_count' => 5,
            'home_and_away' => false,
            'points_win' => 3,
            'points_draw' => 1,
        ]);
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn([
                'format',
                'teams_count',
                'groups_count',
                'qualifiers_per_group',
                'rounds_count',
                'home_and_away',
                'points_win',
                'points_draw',
            ]);
        });
    }
};
