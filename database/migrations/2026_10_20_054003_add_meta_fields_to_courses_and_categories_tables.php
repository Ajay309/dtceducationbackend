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
    foreach (['courses', 'categories'] as $tableName) {
        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            if (! Schema::hasColumn($tableName, 'meta_title')) {
                $table->string('meta_title', 150)->nullable();
            }
            if (! Schema::hasColumn($tableName, 'meta_description')) {
                $table->string('meta_description', 300)->nullable();
            }
        });
    }
}

public function down(): void
{
    // data ki suraksha ke liye kuch drop nahi karte
}
};
