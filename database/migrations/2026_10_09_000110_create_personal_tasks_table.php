<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // Due date/time are the user's local wall-clock values so that
            // "due today" and "overdue" are evaluated in their timezone.
            $table->date('due_date')->nullable();
            $table->time('due_time')->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('category', 20)->default('personal');
            $table->dateTime('completed_at')->nullable();
            $table->nullableMorphs('related');
            $table->timestamps();

            $table->index(['user_id', 'completed_at', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_tasks');
    }
};
