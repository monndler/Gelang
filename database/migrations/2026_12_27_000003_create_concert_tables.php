<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('address');
            $table->string('city')->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('timezone')->default('Asia/Jakarta');
            $table->timestamps();
        });

        Schema::create('concerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained()->restrictOnDelete();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('artist');
            $table->text('description')->nullable();
            $table->json('lineup')->nullable();
            $table->text('terms')->nullable();
            $table->string('poster_path')->nullable();
            $table->dateTime('doors_open_at');
            $table->dateTime('starts_at');
            $table->dateTime('sales_start_at');
            $table->dateTime('sales_end_at');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('gate_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('concert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['concert_id', 'user_id']);
        });

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('concert_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('quota')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->unsignedInteger('sold')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_categories');
        Schema::dropIfExists('gate_assignments');
        Schema::dropIfExists('concerts');
        Schema::dropIfExists('venues');
    }
};
