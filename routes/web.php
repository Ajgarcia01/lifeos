<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\Health\HabitController;
use App\Http\Controllers\Health\HealthController;
use App\Http\Controllers\Health\HealthGoalController;
use App\Http\Controllers\Health\WeeklyTargetController;
use App\Http\Controllers\Health\WorkoutController;
use App\Http\Controllers\MemoryController;
use App\Http\Controllers\PersonalDocumentController;
use App\Http\Controllers\PersonalEventController;
use App\Http\Controllers\PersonalTaskController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\Trips\TripController;
use App\Http\Controllers\Trips\TripItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('today') : to_route('login'))->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('today', TodayController::class)->name('today');

    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::resource('events', PersonalEventController::class)->only(['store', 'update', 'destroy']);

    Route::resource('tasks', PersonalTaskController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('tasks/{task}/complete', [PersonalTaskController::class, 'complete'])->name('tasks.complete');
    Route::patch('tasks/{task}/reopen', [PersonalTaskController::class, 'reopen'])->name('tasks.reopen');

    Route::prefix('health')->name('health.')->group(function () {
        Route::get('/', HealthController::class)->name('index');
        Route::put('weekly-target', WeeklyTargetController::class)->name('weekly-target');
        Route::resource('workouts', WorkoutController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('goals', HealthGoalController::class)->only(['store', 'update', 'destroy']);
        Route::resource('habits', HabitController::class)->only(['store', 'update', 'destroy']);
        Route::post('habits/{habit}/toggle', [HabitController::class, 'toggle'])->name('habits.toggle');
    });

    Route::resource('trips', TripController::class)->except(['create', 'edit']);
    Route::resource('trips.items', TripItemController::class)->only(['store', 'update', 'destroy'])->scoped();

    Route::get('life', [PersonController::class, 'index'])->name('people.index');
    Route::resource('life/people', PersonController::class)
        ->only(['show', 'store', 'update', 'destroy'])
        ->names('people')
        ->parameters(['people' => 'person']);

    Route::resource('documents', PersonalDocumentController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('documents/{document}/file', [PersonalDocumentController::class, 'file'])->name('documents.file');
    Route::get('documents/{document}/identifier', [PersonalDocumentController::class, 'identifier'])
        ->middleware('throttle:30,1')
        ->name('documents.identifier');

    Route::resource('memory', MemoryController::class)->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
