<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('destination');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('planned');
            $table->timestamps();

            $table->index(['user_id', 'starts_on']);
        });

        Schema::create('trip_items', function (Blueprint $table) {
            $table->id();
            // Items have no meaning without their trip; ownership flows through it.
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('title');
            // Floating local times at the destination (as on booking confirmations).
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('booking_reference', 100)->nullable();
            $table->string('url', 2048)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['trip_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_items');
        Schema::dropIfExists('trips');
    }
};
