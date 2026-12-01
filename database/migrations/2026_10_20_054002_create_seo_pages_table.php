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
    Schema::create('seo_pages', function (Blueprint $table) {
        $table->id();
        $table->string('page_key', 50)->unique();   // home, courses, about...
        $table->string('title', 150)->nullable();
        $table->string('description', 300)->nullable();
        $table->string('og_image', 500)->nullable();
        $table->boolean('noindex')->default(false);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('seo_pages');
}
};
