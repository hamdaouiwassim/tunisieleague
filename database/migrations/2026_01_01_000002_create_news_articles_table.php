<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('category')->index(); // match_report, club_news, national_team, analysis
            $table->json('title'); // {ar, en, fr}
            $table->json('excerpt'); // {ar, en, fr}
            $table->json('body'); // {ar, en, fr}
            $table->foreignId('club_id')->nullable()->constrained('clubs')->nullOnDelete();
            $table->string('author_name');
            $table->boolean('is_featured')->default(false);
            $table->unsignedTinyInteger('reading_minutes')->default(3);
            $table->timestamp('published_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_articles');
    }
};
