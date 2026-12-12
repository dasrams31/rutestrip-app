<?php

namespace App\Http\Controllers;

use App\Services\MountainService;

/**
 * Mountain pages: the list of mountains and one page per mountain with all of
 * its routes side by side. Built from the route list (MountainService).
 */
class MountainController extends Controller
{
    public function __construct(private MountainService $mountains)
    {
    }

    public function index()
    {
        $all = $this->mountains->all()->values();

        return view('mountains.index', [
            'mountains' => $all,
            'provinces' => $all->pluck('provinces')->flatten()->unique()->sort()->values(),
        ]);
    }

    public function show(string $mountain)
    {
        $found = $this->mountains->find($mountain);
        if (! $found) {
            // A name that now lives under another mountain ("lawu-tahura" is Gunung Lawu).
            $merged = $this->mountains->slugOf(str_replace('-', ' ', $mountain));
            if ($merged !== $mountain && $this->mountains->find($merged)) {
                return redirect()->route('mountains.show', $merged, 301);
            }
        }
        abort_unless($found, 404);

        return view('mountains.show', [
            'mountain' => $found,
            'routes'   => $this->mountains->routes($found),
            'nearby'   => $this->mountains->nearby($found),
            'hikers'   => $this->mountains->hikers($found),
        ]);
    }
}
