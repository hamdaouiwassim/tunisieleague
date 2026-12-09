<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->json('player_name'); // {ar, en, fr}
            $table->string('position', 10); // GK, DF, MF, FW
            $table->foreignId('from_club_id')->nullable()->constrained('clubs')->nullOnDelete();
            $table->json('from_club_external')->nullable(); // {ar, en, fr}
            $table->foreignId('to_club_id')->nullable()->constrained('clubs')->nullOnDelete();
            $table->json('to_club_external')->nullable(); // {ar, en, fr}
            $table->string('transfer_type', 20)->default('permanent'); // permanent, loan, free
            $table->json('fee_display'); // {ar, en, fr}
            $table->string('status', 20)->default('official')->index(); // official, rumor
            $table->json('summary'); // {ar, en, fr}
            $table->timestamp('announced_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
