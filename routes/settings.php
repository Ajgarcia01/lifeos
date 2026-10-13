<?php

use App\Http\Controllers\Settings\GoogleCalendarController;
use App\Http\Controllers\Settings\IntegrationsController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('settings', fn () => to_route('profile.edit'));

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('settings/preferences', [PreferencesController::class, 'edit'])->name('preferences.edit');
    Route::patch('settings/preferences', [PreferencesController::class, 'update'])->name('preferences.update');

    Route::get('settings/integrations', [IntegrationsController::class, 'edit'])->name('integrations.edit');
    Route::get('settings/google', fn () => to_route('integrations.edit'));
    Route::get('settings/google/connect', [GoogleCalendarController::class, 'redirect'])->name('google.redirect');
    Route::get('settings/google/callback', [GoogleCalendarController::class, 'callback'])->name('google.callback');
    Route::post('settings/google/sync', [GoogleCalendarController::class, 'sync'])->middleware('throttle:6,1')->name('google.sync');
    Route::delete('settings/google', [GoogleCalendarController::class, 'destroy'])->name('google.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
