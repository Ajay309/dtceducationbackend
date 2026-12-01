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
    Schema::create('login_otps', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->constrained()->cascadeOnDelete();
        $t->string('challenge_hash', 64)->unique();
        $t->string('code_hash', 64);
        $t->unsignedTinyInteger('attempts')->default(0);
        $t->unsignedTinyInteger('resends')->default(0);
        $t->dateTime('last_sent_at')->nullable();
        $t->dateTime('expires_at');
        $t->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('login_otps');
}
};
