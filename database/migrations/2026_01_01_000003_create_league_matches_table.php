<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('league_matches', function (Blueprint $table) {
            $table->id();
            $table->string('season', 20)->default('2025-2026');
            $table->unsignedTinyInteger('round')->index();
            $table->foreignId('home_club_id')->constrained('clubs')->cascadeOnDelete();
            $table->foreignId('away_club_id')->constrained('clubs')->cascadeOnDelete();
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->string('status', 20)->default('scheduled')->index(); // finished, live, scheduled
            $table->unsignedTinyInteger('minute')->nullable();
            $table->json('venue'); // {ar, en, fr}
            $table->json('scorers')->nullable(); // [{player: {ar,en,fr}, minute: 23, team: 'home'|'away'}]
            $table->timestamp('kickoff_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('league_matches');
    }
};
