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
 * GET /routes/{route}/rencana?tanggal=2026-12-20&mulai=06:00&tempo=biasa[&pos=3&istirahat=10][&beban=12&berat=60]
 * "Rencana pendakian": schedule with a turnaround time, the forecast for that day,
 * a packing list and a text to send to the people at home. No account, nothing stored.
 */
class TripPlanController extends Controller
{
    public function show(Request $request, HikingRoute $route, TripPlanService $plans): View
    {
        $input = $plans->input($request->query('tanggal'), $request->query('mulai'), $request->query('tempo'));
        // Optional: rest stops and backpack weight. Left out of the address when not used.
        $extras = $plans->extras($request->query('pos'), $request->query('istirahat'), $request->query('beban'), $request->query('berat'));
        $schedule = $plans->schedule($route, $input['date'], $input['start'], $input['pace'], $extras);
        $query = ['tanggal' => $input['date']->format('Y-m-d'), 'mulai' => $input['start'], 'tempo' => $input['pace']]
            + ($extras['stops'] > 0 ? ['pos' => $extras['stops'], 'istirahat' => $extras['rest']] : [])
            + ($extras['load'] > 0 ? ['beban' => $extras['load'], 'berat' => $extras['weight']] : []);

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
            'extras'     => $extras,
            'planUrl'    => route('routes.plan', [$route] + $query),
        ]);
    }
}
