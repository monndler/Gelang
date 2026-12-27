<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('concert_id')->constrained()->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('total');
            $table->string('status')->default('pending');
            $table->text('qr_url')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'concert_id']);
        });

        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_category_id')->constrained()->cascadeOnDelete();
            $table->string('row_label', 2);
            $table->unsignedSmallInteger('number');
            $table->string('status')->default('available');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['ticket_category_id', 'row_label', 'number']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('seat_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('holder_name')->nullable();
            $table->unsignedBigInteger('unit_price');
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->restrictOnDelete();
            $table->string('qr_token', 64)->unique();
            $table->string('code', 9)->unique();
            $table->dateTime('redeemed_at')->nullable();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->text('note')->nullable();
            $table->foreignId('refunded_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('refunded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('seats');
        Schema::dropIfExists('orders');
    }
};
