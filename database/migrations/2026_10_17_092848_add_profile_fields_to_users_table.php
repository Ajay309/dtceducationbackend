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
    Schema::table('users', function (Blueprint $table) {
        if (! Schema::hasColumn('users', 'phone')) {
            $table->string('phone', 20)->nullable();
        }
        if (! Schema::hasColumn('users', 'avatar')) {
            $table->string('avatar')->nullable();
        }
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        // purane data ki suraksha ke liye kuch drop nahi karte
    });
}
};
