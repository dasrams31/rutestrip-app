<?php

namespace App\Http\Controllers;

use App\Models\HikingRoute;
use App\Models\TrailReport;
use App\Services\RouteConditionsService;
use App\Services\TripPlanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GET /routes/{route}/rencana?tanggal=2026-12-20&mulai=06:00&tempo=biasa
 * "Rencana pendakian": schedule with a turnaround time, the forecast for that day,
 * a packing list and a text to send to the people at home. No account, nothing stored.
 */
class TripPlanController extends Controller
{
    public function show(Request $request, HikingRoute $route, TripPlanService $plans): View
    {
        $input = $plans->input($request->query('tanggal'), $request->query('mulai'), $request->query('tempo'));
        $schedule = $plans->schedule($route, $input['date'], $input['start'], $input['pace']);

        // The forecast reaches FORECAST_DAYS days (today included); further ahead the page says so.
        $today = Carbon::now(RouteConditionsService::TIMEZONE)->startOfDay();
        $daysAhead = (int) $today->diffInDays($input['date']);

        return view('routes.plan', [
            'route'      => $route,
            'input'      => $input,
            'schedule'   => $schedule,
            'packing'    => $plans->packing($route, $schedule),
            'report'     => TrailReport::current()->where('hiking_route_id', $route->id)->orderByDesc('hiked_on')->first(),
            'inForecast' => $daysAhead < RouteConditionsService::FORECAST_DAYS,
            'planUrl'    => route('routes.plan', [$route, 'tanggal' => $input['date']->format('Y-m-d'), 'mulai' => $input['start'], 'tempo' => $input['pace']]),
        ]);
    }
}
