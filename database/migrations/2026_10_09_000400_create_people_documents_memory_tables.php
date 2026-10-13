<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship', 50)->nullable();
            // Birthday split so the year can be unknown.
            $table->unsignedTinyInteger('birthday_month')->nullable();
            $table->unsignedTinyInteger('birthday_day')->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->date('last_seen_on')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'birthday_month', 'birthday_day']);
        });

        Schema::create('personal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 30);
            // Encrypted at rest (e.g. passport number).
            $table->text('identifier')->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->unsignedSmallInteger('reminder_days_before')->nullable();
            $table->text('notes')->nullable();
            // Optional private file; never publicly reachable.
            $table->string('file_path')->nullable();
            $table->string('file_original_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'expires_on']);
        });

        Schema::create('memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('content');
            $table->string('category', 50)->nullable();
            $table->date('happened_on')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'happened_on']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->string('slug', 60);
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
        });

        Schema::create('memory_tag', function (Blueprint $table) {
            $table->foreignId('memory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['memory_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memory_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('memories');
        Schema::dropIfExists('personal_documents');
        Schema::dropIfExists('people');
    }
};
