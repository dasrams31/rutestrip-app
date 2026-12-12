<?php

namespace App\Http\Controllers;

use App\Models\HikingRoute;
use App\Models\TrailReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A hiker files a trail condition report from the route page. It waits for an admin. */
class TrailReportController extends Controller
{
    public function store(Request $request, HikingRoute $route): RedirectResponse
    {
        $back = route('routes.show', $route) . '#laporan-jalur';

        $validator = validator($request->all(), TrailReport::rules(), TrailReport::messages());
        if ($validator->fails()) {
            return redirect($back)->withErrors($validator, 'trailReport')->withInput();
        }

        if (! TrailReport::file($request->user()->id, $route->getKey(), $validator->validated())) {
            return redirect($back)->with('error', __('Laporanmu untuk jalur ini masih menunggu tinjauan.'));
        }

        return redirect($back)->with('success', __('Laporan terkirim. Tampil di halaman ini setelah ditinjau admin.'));
    }
}
