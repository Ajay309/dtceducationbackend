<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('courses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('instructor_id')->constrained('users');
    $table->foreignId('category_id')->constrained();
    $table->string('title');
    $table->string('slug')->unique();
    $table->string('subtitle')->nullable();
    $table->longText('description')->nullable();
    $table->json('what_you_learn')->nullable();
    $table->json('requirements')->nullable();
    $table->enum('level', ['beginner', 'intermediate', 'advanced', 'all'])->default('all');
    $table->string('language', 50)->default('English');
    $table->string('thumbnail')->nullable();
    $table->string('promo_video_id', 100)->nullable();
    $table->decimal('price', 10, 2)->default(0);
    $table->decimal('discount_price', 10, 2)->nullable();
    $table->enum('status', ['draft', 'pending_review', 'published', 'rejected', 'archived'])->default('draft');
    $table->text('rejection_reason')->nullable();
    $table->unsignedInteger('total_lessons')->default(0);
    $table->unsignedInteger('total_duration_seconds')->default(0);
    $table->unsignedInteger('students_count')->default(0);
    $table->decimal('avg_rating', 3, 2)->default(0);
    $table->unsignedInteger('ratings_count')->default(0);
    $table->timestamp('published_at')->nullable();
    $table->timestamps();
    $table->index(['status', 'category_id']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
