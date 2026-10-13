<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_accounts', function (Blueprint $table) {
            $table->id();
            // One connected Google account per user in V1.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('google_id');
            $table->string('email');
            // Tokens are encrypted at rest and never sent to the browser.
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->dateTime('token_expires_at')->nullable();
            $table->json('scopes')->nullable();
            $table->string('calendar_id')->default('primary');
            $table->dateTime('last_synced_at')->nullable();
            $table->string('last_sync_status', 20)->nullable();
            $table->string('last_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::table('personal_events', function (Blueprint $table) {
            // Synchronized events disappear with their Google connection.
            $table->foreignId('google_account_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['google_account_id', 'calendar_id', 'external_id'], 'personal_events_google_unique');
        });
    }

    public function down(): void
    {
        Schema::table('personal_events', function (Blueprint $table) {
            $table->dropUnique('personal_events_google_unique');
            $table->dropConstrainedForeignId('google_account_id');
        });

        Schema::dropIfExists('google_accounts');
    }
};
