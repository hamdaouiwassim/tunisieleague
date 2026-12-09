<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->string('match_phase', 20)->nullable()->after('status');
            $table->timestamp('period_started_at')->nullable()->after('minute');
        });
    }

    public function down(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->dropColumn(['match_phase', 'period_started_at']);
        });
    }
};
