<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One hike certificate (see the certificates migration). Public once approved,
 * at /c/{code}; before that only its owner and admins can open it.
 */
class Certificate extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    /** A hiker can have this many requests waiting for review at once. */
    public const MAX_PENDING = 5;

    protected $fillable = [
        'code', 'user_id', 'hiking_route_id', 'route_name', 'mountain_name', 'trail_name', 'summit_elevation_m', 'team_name', 'quote', 'hiker_name', 'hiked_on', 'photo_path', 'photo_public',
        'photo_lat', 'photo_lng', 'photo_taken_at', 'photo_distance_km', 'status', 'review_note', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'hiked_on'          => 'date',
            'photo_public'      => 'boolean',
            'photo_lat'         => 'float',
            'photo_lng'         => 'float',
            'photo_taken_at'    => 'datetime',
            'photo_distance_km' => 'float',
            'reviewed_at'       => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(HikingRoute::class, 'hiking_route_id');
    }

    /** The hiker wrote the mountain and trail themselves (not picked from the route list). */
    public function isCustomRoute(): bool
    {
        return $this->mountain_name !== null;
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    public function photoUrl(): string
    {
        return Storage::disk('public')->url($this->photo_path);
    }

    public static function statusLabels(): array
    {
        return [
            self::PENDING  => __('Menunggu ditinjau'),
            self::APPROVED => __('Terbit'),
            self::REJECTED => __('Ditolak'),
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }
}
