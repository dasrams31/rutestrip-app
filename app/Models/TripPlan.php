<?php

namespace App\Models;

use App\Services\RouteConditionsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * A trip plan saved by a signed-in hiker: the inputs of "Rencana pendakian"
 * (routes.plan). The schedule itself is never stored; opening a saved plan
 * opens the plan page with these inputs.
 */
class TripPlan extends Model
{
    /** A hiker keeps at most this many plans. */
    public const MAX_PER_USER = 20;

    protected $fillable = ['user_id', 'hiking_route_id', 'hike_date', 'start', 'pace', 'stops', 'rest', 'load', 'weight'];

    protected $casts = [
        'hike_date' => 'date:Y-m-d',
        'stops'     => 'integer',
        'rest'      => 'integer',
        'load'      => 'integer',
        'weight'    => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function route()
    {
        return $this->belongsTo(HikingRoute::class, 'hiking_route_id');
    }

    /** Query string of the plan page, with the optional inputs only when they are used. */
    public function planQuery(): array
    {
        return ['tanggal' => $this->hike_date->format('Y-m-d'), 'mulai' => $this->start, 'tempo' => $this->pace]
            + ($this->stops > 0 ? ['pos' => $this->stops, 'istirahat' => $this->rest] : [])
            + ($this->load > 0 ? ['beban' => $this->load, 'berat' => $this->weight] : []);
    }

    /** The day of the hike is over (in the timezone the plan page uses). */
    public function isPast(): bool
    {
        return $this->hike_date->format('Y-m-d') < Carbon::now(RouteConditionsService::TIMEZONE)->format('Y-m-d');
    }
}
