<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('league_scorers', function (Blueprint $table) {
            $table->id();
            $table->string('season', 20)->default('2025-2026')->index();
            $table->foreignId('club_id')->constrained('clubs')->cascadeOnDelete();
            $table->string('player_name');
            $table->unsignedSmallInteger('goals')->default(0)->index();
            $table->unsignedSmallInteger('assists')->default(0);
            $table->unsignedSmallInteger('penalties')->default(0);
            $table->unsignedSmallInteger('matches_played')->default(0);
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('league_scorers');
    }
};
