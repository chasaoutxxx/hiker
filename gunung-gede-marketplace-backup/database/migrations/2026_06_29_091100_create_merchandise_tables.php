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
        // 1. Merchandises Table
        Schema::create('merchandises', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->integer('stock')->default(0);
            $table->string('cover_image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Merchandise Orders Table
        Schema::create('merchandise_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('order_code')->unique();
            $table->decimal('total_amount', 12, 2);
            $table->text('shipping_address');
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->string('courier')->nullable();
            $table->string('resi_number')->nullable();
            $table->string('status')->default('pending'); // pending, paid, processed, completed, cancelled
            $table->string('payment_method')->default('manual_transfer'); // manual_transfer, midtrans
            $table->string('proof_of_transfer')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Merchandise Order Items Table
        Schema::create('merchandise_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('merchandise_orders')->onDelete('cascade');
            $table->foreignId('merchandise_id')->constrained('merchandises')->onDelete('cascade');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchandise_order_items');
        Schema::dropIfExists('merchandise_orders');
        Schema::dropIfExists('merchandises');
    }
};
