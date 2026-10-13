<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WeeklyTargetController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'weekly_workout_target' => ['nullable', 'integer', 'min:1', 'max:14'],
        ]);

        $request->user()->update($validated);

        return back();
    }
}
