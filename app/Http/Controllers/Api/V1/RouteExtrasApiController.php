<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\HikingRoute;
use App\Models\Rating;
use App\Models\TrailReport;
use App\Services\ActivityLogger;
use App\Services\RouteApiPresenter;
use App\Services\RouteConditionsService;
use App\Services\SsoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Route page extras for the mobile app (docs/API.md): reviews, live conditions
 * and the GPX version history, as on the website's route page.
 */
class RouteExtrasApiController extends Controller
{
    public function __construct(private RouteApiPresenter $present, private SsoService $sso)
    {
    }

    /** GET /api/v1/routes/{id}/reviews: average, count, latest 30 written reviews, the viewer's own rating. */
    public function reviews(Request $request, HikingRoute $route): JsonResponse
    {
        $ratings  = Rating::where('hiking_route_id', $route->id)->pluck('rating', 'user_id');
        $comments = Comment::with('user:id,name')->where('hiking_route_id', $route->id)->latest('id')->take(30)->get();
        $user     = $this->sso->user($request->bearerToken());

        return response()->json([
            'average_rating' => $ratings->isEmpty() ? null : round((float) $ratings->avg(), 1),
            'review_count'   => $ratings->count(),
            'my_rating'      => $user ? ($ratings[$user->id] ?? null) : null,
            'reviews'        => $comments->map(fn(Comment $c) => $this->present->review($c, isset($ratings[$c->user_id]) ? (int) $ratings[$c->user_id] : null))->values(),
        ]);
    }

    /** POST /api/v1/routes/{id}/reviews {rating 1-5, comment?}: same rules as the website form. */
    public function storeReview(Request $request, HikingRoute $route): JsonResponse
    {
        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);
        $userId = $request->user()->id;

        $rating = Rating::updateOrCreate(['user_id' => $userId, 'hiking_route_id' => $route->id], ['rating' => $data['rating']]);
        $comment = trim((string) ($data['comment'] ?? ''));
        if ($comment !== '') {
            Comment::create(['user_id' => $userId, 'hiking_route_id' => $route->id, 'content' => $comment]);
        }

        app(ActivityLogger::class)->log('review.created', null, $route, [
            'name' => $route->name, 'rating' => (int) $data['rating'], 'comment' => $comment !== '', 'repeat' => ! $rating->wasRecentlyCreated, 'via' => 'app',
        ]);

        return $this->reviews($request, $route)->setStatusCode(201);
    }

    /**
     * GET /api/v1/routes/{id}/trail-reports: the recent approved condition reports, newest hike first.
     * With a token, my_pending says the viewer's own report still waits for an admin.
     */
    public function trailReports(Request $request, HikingRoute $route): JsonResponse
    {
        $reports = TrailReport::current()->with('user:id,name')->where('hiking_route_id', $route->id)
            ->orderByDesc('hiked_on')->orderByDesc('id')->limit(5)->get();
        $user = $request->user() ?? $this->sso->user($request->bearerToken());

        return response()->json([
            'fresh_days' => TrailReport::FRESH_DAYS,
            'my_pending' => $user !== null && TrailReport::where('hiking_route_id', $route->id)
                ->where('user_id', $user->id)->where('status', TrailReport::PENDING)->exists(),
            'data'       => $reports->map(fn(TrailReport $r) => [
                'id'          => (int) $r->id,
                'name'        => $r->user?->name ?? __('Pendaki'),
                'hiked_on'    => $r->hiked_on->toDateString(),
                'state'       => $r->state,
                'state_label' => $r->stateLabel(),
                'water'       => $r->water,
                'water_label' => $r->waterLabel(),
                'note'        => $r->note,
            ])->values(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** POST /api/v1/routes/{id}/trail-reports {hiked_on, state, water?, note}: same rules as the website form. */
    public function storeTrailReport(Request $request, HikingRoute $route): JsonResponse
    {
        $data = $request->validate(TrailReport::rules(), TrailReport::messages());

        if (! TrailReport::file($request->user()->id, $route->id, $data)) {
            return response()->json(['message' => __('Laporanmu untuk jalur ini masih menunggu tinjauan.')], 422);
        }

        return $this->trailReports($request, $route)->setStatusCode(201);
    }

    /** GET /api/v1/routes/{id}/conditions: basecamp/summit, location, weather and safety notes (cached server side). */
    public function conditions(HikingRoute $route, RouteConditionsService $conditions): JsonResponse
    {
        return response()->json($conditions->conditions($route), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * GET /api/v1/routes/{id}/plan?tanggal=2026-12-20&mulai=06:00&tempo=biasa
     * "Rencana pendakian" for the app: the schedule, packing list and share text of the web
     * page (routes.plan), already worded in the request language. Nothing is stored.
     */
    public function plan(Request $request, HikingRoute $route, \App\Services\TripPlanService $plans): JsonResponse
    {
        $input = $plans->input($request->query('tanggal'), $request->query('mulai'), $request->query('tempo'));
        $schedule = $plans->schedule($route, $input['date'], $input['start'], $input['pace']);
        $url = route('routes.plan', [$route, 'tanggal' => $input['date']->format('Y-m-d'), 'mulai' => $input['start'], 'tempo' => $input['pace']]);

        return response()->json($plans->present($route, $input, $schedule, $url), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** GET /api/v1/routes/{id}/versions: GPX file history with fingerprints and download links. */
    public function versions(HikingRoute $route): JsonResponse
    {
        $versions = $route->gpxVersions()->with('uploader:id,name')->orderByDesc('version_number')->get();

        return response()->json([
            'data' => $versions->map(fn($v) => [
                'version'      => (int) $v->version_number,
                'active'       => (bool) $v->is_active,
                'status'       => $v->verification_status,
                'status_label' => __($v->verification_status_explanation),
                'hash'         => $v->file_hash,
                'change_log'   => $v->change_log,
                'uploader'     => $v->uploader?->name ?? 'Tim RuteStrip',
                'created_at'   => $v->created_at?->toIso8601String(),
                'download_url' => $route->gpxDownloadBlocked() ? null : route('routes.provenance.download-version', [$route, $v]),
            ])->values(),
        ]);
    }
}
