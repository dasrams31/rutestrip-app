<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * What a hiker found on a route on a given day. Public only after an admin
 * approves it, and only while it is recent: an old report says nothing about
 * the trail today.
 */
class TrailReport extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public const STATES = ['open', 'caution', 'closed'];
    public const WATER = ['available', 'dry'];

    /** A report is shown, and can be filed, for a hike at most this many days ago. */
    public const FRESH_DAYS = 60;

    protected $fillable = ['user_id', 'hiking_route_id', 'hiked_on', 'state', 'water', 'note', 'status', 'review_note', 'reviewed_by', 'reviewed_at'];

    protected $attributes = ['status' => self::PENDING];

    protected $casts = ['hiked_on' => 'date', 'reviewed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function route()
    {
        return $this->belongsTo(HikingRoute::class, 'hiking_route_id');
    }

    /** Approved and recent enough to show on the route page. */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('status', self::APPROVED)->whereDate('hiked_on', '>=', now()->subDays(self::FRESH_DAYS)->toDateString());
    }

    public function stateLabel(): string
    {
        return match ($this->state) {
            'open'    => __('Bisa dilalui'),
            'caution' => __('Perlu hati-hati'),
            default   => __('Tidak bisa dilalui'),
        };
    }

    public function waterLabel(): ?string
    {
        return match ($this->water) {
            'available' => __('Sumber air ada'),
            'dry'       => __('Sumber air kering'),
            default     => null,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::APPROVED => __('Ditampilkan'),
            self::REJECTED => __('Ditolak'),
            default        => __('Menunggu tinjauan'),
        };
    }
}
