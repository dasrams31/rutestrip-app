<?php

namespace App\Http\Controllers;

use App\Models\HikingRoute;
use App\Models\TrailReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A hiker files a trail condition report from the route page. It waits for an admin. */
class TrailReportController extends Controller
{
    public function store(Request $request, HikingRoute $route): RedirectResponse
    {
        $back = route('routes.show', $route) . '#laporan-jalur';
        $earliest = now()->subDays(TrailReport::FRESH_DAYS)->toDateString();

        $validator = validator($request->all(), [
            'hiked_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $earliest],
            'state'    => ['required', Rule::in(TrailReport::STATES)],
            'water'    => ['nullable', Rule::in(TrailReport::WATER)],
            'note'     => ['required', 'string', 'min:20', 'max:600'],
        ], [
            'hiked_on.before_or_equal' => __('Tanggal pendakian tidak boleh di masa depan.'),
            'hiked_on.after_or_equal'  => __('Laporan hanya untuk pendakian dalam :days hari terakhir.', ['days' => TrailReport::FRESH_DAYS]),
            'note.min'                 => __('Tulis minimal 20 huruf supaya pendaki lain tahu apa yang kamu temui.'),
        ]);
        if ($validator->fails()) {
            return redirect($back)->withErrors($validator, 'trailReport')->withInput();
        }

        if (TrailReport::where('user_id', $request->user()->id)->where('hiking_route_id', $route->getKey())->where('status', TrailReport::PENDING)->exists()) {
            return redirect($back)->with('error', __('Laporanmu untuk jalur ini masih menunggu tinjauan.'));
        }

        $data = $validator->validated();
        TrailReport::create([
            'user_id'         => $request->user()->id,
            'hiking_route_id' => $route->getKey(),
            'hiked_on'        => $data['hiked_on'],
            'state'           => $data['state'],
            'water'           => $data['water'] ?? null,
            'note'            => trim(preg_replace('/\s+/u', ' ', $data['note'])),
        ]);

        return redirect($back)->with('success', __('Laporan terkirim. Tampil di halaman ini setelah ditinjau admin.'));
    }
}
