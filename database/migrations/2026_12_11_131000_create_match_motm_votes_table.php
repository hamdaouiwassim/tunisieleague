<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_motm_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_match_id')->constrained('league_matches')->cascadeOnDelete();
            $table->foreignId('club_member_id')->constrained('club_members')->cascadeOnDelete();
            $table->string('device_id', 100);
            $table->timestamps();

            $table->unique(['league_match_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_motm_votes');
    }
};
