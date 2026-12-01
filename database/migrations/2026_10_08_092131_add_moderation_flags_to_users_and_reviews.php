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
    if (! Schema::hasColumn('users', 'is_blocked')) {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_blocked')->default(false);
        });
    }

    if (! Schema::hasColumn('reviews', 'is_hidden')) {
        Schema::table('reviews', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false)->index();
        });
    }
}

public function down(): void
{
    if (Schema::hasColumn('reviews', 'is_hidden')) {
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn('is_hidden'));
    }
    // users.is_blocked ko down me nahi hata rahe, kyunki ho sakta h wo pehle se exist karta tha
}
};
