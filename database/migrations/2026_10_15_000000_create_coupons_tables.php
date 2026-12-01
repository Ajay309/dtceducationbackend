<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('description')->nullable();
            $table->enum('type', ['percent', 'fixed']);
            $table->decimal('value', 10, 2);
            $table->decimal('max_discount', 10, 2)->nullable();      // sirf percent coupon ke liye upar ki limit
            $table->decimal('min_order_amount', 10, 2)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();       // kul kitni baar (null = unlimited)
            $table->unsignedInteger('per_user_limit')->default(1);
            $table->unsignedInteger('used_count')->default(0);       // sirf paid orders ginte h
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete(); // ek order ek hi baar
            $table->decimal('discount_amount', 10, 2);
            $table->timestamps();
        });

        // Order me coupon ki copy rakhte h, taaki coupon baad me badle ya hate to purana hisaab na bigde
        Schema::table('orders', function (Blueprint $table) {
            $table->string('coupon_code', 50)->nullable();
            $table->decimal('coupon_discount', 10, 2)->default(0);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('coupon_discount', 10, 2)->default(0);   // order ke coupon ka is item par hissa
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('coupon_discount'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['coupon_code', 'coupon_discount']));
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
    }
};