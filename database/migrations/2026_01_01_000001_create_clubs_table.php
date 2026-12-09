<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('short_name', 10);
            $table->json('name'); // {ar, en, fr}
            $table->json('city'); // {ar, en, fr}
            $table->json('stadium'); // {ar, en, fr}
            $table->string('primary_color', 20)->default('#C8102E');
            $table->string('secondary_color', 20)->default('#FFFFFF');
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->unsignedSmallInteger('titles_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clubs');
    }
};
