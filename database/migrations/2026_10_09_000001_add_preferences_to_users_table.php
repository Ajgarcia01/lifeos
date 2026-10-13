<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->default('UTC')->after('password');
            $table->string('locale', 5)->default('en')->after('timezone');
            $table->string('date_format', 10)->default('d/m/Y')->after('locale');
            $table->unsignedTinyInteger('week_starts_on')->default(1)->after('date_format');
            $table->string('units', 10)->default('metric')->after('week_starts_on');

            // Notification preferences (prepared for future reminders; no push in V1).
            $table->boolean('daily_summary_enabled')->default(false)->after('units');
            $table->time('daily_summary_time')->nullable()->after('daily_summary_enabled');
            $table->boolean('document_reminders_enabled')->default(true)->after('daily_summary_time');
            $table->boolean('birthday_reminders_enabled')->default(true)->after('document_reminders_enabled');
            $table->boolean('trip_reminders_enabled')->default(true)->after('birthday_reminders_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'timezone',
                'locale',
                'date_format',
                'week_starts_on',
                'units',
                'daily_summary_enabled',
                'daily_summary_time',
                'document_reminders_enabled',
                'birthday_reminders_enabled',
                'trip_reminders_enabled',
            ]);
        });
    }
};
