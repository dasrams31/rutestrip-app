<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * One page view (written by App\Http\Middleware\TrackVisit, read on
 * /admin/pengunjung). "visitor" is a daily hash, not an address.
 */
class PageVisit extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const KEEP_DAYS = 90;

    protected $fillable = ['day', 'visitor', 'path', 'referrer', 'device', 'is_member'];

    protected function casts(): array
    {
        return [
            'is_member'  => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function prunable(): Builder
    {
        return static::where('day', '<', now()->subDays(self::KEEP_DAYS)->toDateString());
    }
}
