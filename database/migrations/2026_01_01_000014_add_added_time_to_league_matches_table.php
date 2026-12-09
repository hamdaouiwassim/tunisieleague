<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->unsignedTinyInteger('added_time')->default(0)->after('minute');
            $table->boolean('auto_finish')->default(true)->after('added_time');
        });
    }

    public function down(): void
    {
        Schema::table('league_matches', function (Blueprint $table) {
            $table->dropColumn(['added_time', 'auto_finish']);
        });
    }
};
