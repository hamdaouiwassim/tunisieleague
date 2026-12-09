<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('league_standings', function (Blueprint $table) {
            $table->id();
            $table->string('season', 20)->index();
            $table->foreignId('club_id')->constrained('clubs')->cascadeOnDelete();
            $table->unsignedSmallInteger('played')->default(0);
            $table->unsignedSmallInteger('won')->default(0);
            $table->unsignedSmallInteger('drawn')->default(0);
            $table->unsignedSmallInteger('lost')->default(0);
            $table->unsignedSmallInteger('gf')->default(0);
            $table->unsignedSmallInteger('ga')->default(0);
            $table->integer('points')->default(0);
            $table->boolean('is_manual')->default(true);
            $table->timestamps();

            $table->unique(['season', 'club_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('league_standings');
    }
};
