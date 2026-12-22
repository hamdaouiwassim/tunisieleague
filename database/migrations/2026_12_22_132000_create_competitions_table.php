<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('slug', 120)->unique();
            $table->string('name', 160);
            $table->string('short_name', 100);
            $table->string('type', 32)->default('league'); // league, cup, continental
            $table->string('logo_path')->nullable();
            $table->boolean('affects_standings')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('competitions')->insert([
            [
                'key' => 'ligue_1',
                'slug' => 'tunisian-ligue-1',
                'name' => 'الرابطة المحترفة الأولى',
                'short_name' => 'الرابطة 1',
                'type' => 'league',
                'logo_path' => null,
                'affects_standings' => true,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'caf_champions_league',
                'slug' => 'caf-champions-league',
                'name' => 'دوري أبطال أفريقيا',
                'short_name' => 'دوري أبطال أفريقيا',
                'type' => 'continental',
                'logo_path' => null,
                'affects_standings' => false,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'caf_confederation_cup',
                'slug' => 'caf-confederation-cup',
                'name' => 'كأس الكونفدرالية الأفريقية',
                'short_name' => 'كأس الكونفدرالية',
                'type' => 'continental',
                'logo_path' => null,
                'affects_standings' => false,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'tunisian_cup',
                'slug' => 'tunisian-cup',
                'name' => 'كأس تونس',
                'short_name' => 'كأس تونس',
                'type' => 'cup',
                'logo_path' => null,
                'affects_standings' => false,
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('competitions');
    }
};
