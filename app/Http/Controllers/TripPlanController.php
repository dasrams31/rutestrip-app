<?php

namespace App\Http\Controllers;

use App\Models\HikingRoute;
use App\Models\TrailReport;
use App\Models\TripPlan;
use App\Services\RouteConditionsService;
use App\Services\TripPlanService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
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
            'planQuery'  => $query,
            'savedPlan'  => $request->user() ? $this->find($request->user()->id, $route, $input, $extras) : null,
            'planUrl'    => route('routes.plan', [$route] + $query),
        ]);
    }

    /** Guests who want to save are sent here: after signing in they land on the same plan again. */
    public function signedIn(Request $request, HikingRoute $route, TripPlanService $plans): RedirectResponse
    {
        [$input, $extras] = $this->cleaned($request, $plans);

        return redirect()->route('routes.plan', [$route] + $this->planQuery($input, $extras));
    }

    /** POST /routes/{route}/rencana/simpan: keeps the inputs on the account. Saving the same plan twice keeps one. */
    public function store(Request $request, HikingRoute $route, TripPlanService $plans): RedirectResponse
    {
        [$input, $extras] = $this->cleaned($request, $plans);
        $back = redirect()->route('routes.plan', [$route] + $this->planQuery($input, $extras));
        $user = $request->user();

        if ($this->find($user->id, $route, $input, $extras)) {
            return $back->with('plan_saved', __('Rencana ini sudah tersimpan di dashboard.'));
        }
        if (TripPlan::where('user_id', $user->id)->count() >= TripPlan::MAX_PER_USER) {
            return $back->with('plan_full', __('Kamu sudah menyimpan :n rencana. Hapus salah satu di dashboard sebelum menyimpan yang baru.', ['n' => TripPlan::MAX_PER_USER]));
        }

        TripPlan::create($this->values($input, $extras) + ['user_id' => $user->id, 'hiking_route_id' => $route->id]);

        return $back->with('plan_saved', __('Rencana tersimpan. Kamu bisa membukanya lagi dari dashboard.'));
    }

    /** DELETE /user/rencana/{plan}: only the owner. */
    public function destroy(Request $request, int $plan): RedirectResponse
    {
        TripPlan::where('user_id', $request->user()->id)->whereKey($plan)->firstOrFail()->delete();

        return redirect()->route('user.dashboard')->with('success', __('Rencana dihapus.'));
    }

    /** Same cleaning as the page: wrong values fall back to the defaults. */
    private function cleaned(Request $request, TripPlanService $plans): array
    {
        return [
            $plans->input($request->input('tanggal'), $request->input('mulai'), $request->input('tempo')),
            $plans->extras($request->input('pos'), $request->input('istirahat'), $request->input('beban'), $request->input('berat')),
        ];
    }

    private function planQuery(array $input, array $extras): array
    {
        return ['tanggal' => $input['date']->format('Y-m-d'), 'mulai' => $input['start'], 'tempo' => $input['pace']]
            + ($extras['stops'] > 0 ? ['pos' => $extras['stops'], 'istirahat' => $extras['rest']] : [])
            + ($extras['load'] > 0 ? ['beban' => $extras['load'], 'berat' => $extras['weight']] : []);
    }

    /** Unused optional inputs are stored as their defaults, so two equal plans compare equal. */
    private function values(array $input, array $extras): array
    {
        return [
            'hike_date' => $input['date']->format('Y-m-d'),
            'start'     => $input['start'],
            'pace'      => $input['pace'],
            'stops'     => $extras['stops'],
            'rest'      => $extras['stops'] > 0 ? $extras['rest'] : TripPlanService::DEFAULT_REST,
            'load'      => $extras['load'],
            'weight'    => $extras['load'] > 0 ? $extras['weight'] : TripPlanService::DEFAULT_WEIGHT,
        ];
    }

    private function find(int $userId, HikingRoute $route, array $input, array $extras): ?TripPlan
    {
        $values = $this->values($input, $extras);

        return TripPlan::where('user_id', $userId)->where('hiking_route_id', $route->id)
            ->whereDate('hike_date', $values['hike_date'])
            ->where(collect($values)->except('hike_date')->all())->first();
    }
}
