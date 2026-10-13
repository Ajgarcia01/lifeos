<?php

namespace App\Http\Controllers;

use App\Enums\EventCategory;
use App\Services\Today\TodayService;
use App\Support\TaskFormOptions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, TodayService $today): Response
    {
        return Inertia::render('Today', [
            'today' => $today->buildFor($request->user(), $request),
            'taskOptions' => TaskFormOptions::for($request->user()),
            'eventCategories' => array_column(EventCategory::cases(), 'value'),
        ]);
    }
}
