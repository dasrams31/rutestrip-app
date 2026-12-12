<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\HikingRoute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Hike certificates: stores the request with its photo and works out what the
 * photo itself says (EXIF place and time), so the admin has more than the picture.
 */
class CertificateService
{
    public function __construct(private SocialService $social)
    {
    }

    /**
     * $route is null when the hiker wrote the mountain and trail themselves; the
     * photo's place cannot be compared with a track then.
     *
     * @param  array{hiker_name: string, hiked_on: string, photo_public: bool, mountain_name?: ?string, trail_name?: ?string, summit_elevation_m?: ?int, team_name?: ?string, quote?: ?string}  $data
     *
     * @throws ValidationException when the photo is not a usable image
     */
    public function request(User $user, ?HikingRoute $route, array $data, UploadedFile $photo): Certificate
    {
        if ($error = $this->social->photoError($photo)) {
            throw ValidationException::withMessages(['photo' => $error]);
        }

        // Read before storing: the stored copy is re-encoded and carries no EXIF.
        $exif = $this->exif($photo->getRealPath());
        $path = $this->social->storePhoto($photo, 'certificates');

        try {
            return Certificate::create([
                'code'              => $this->newCode(),
                'user_id'           => $user->getKey(),
                'hiking_route_id'   => $route?->getKey(),
                'route_name'        => $route ? $route->name : trim($data['mountain_name'] . (($data['trail_name'] ?? null) ? ' via ' . $data['trail_name'] : '')),
                'mountain_name'     => $route ? null : $data['mountain_name'],
                'trail_name'        => $route ? null : ($data['trail_name'] ?? null),
                'summit_elevation_m' => $data['summit_elevation_m'] ?? null,
                'team_name'         => $data['team_name'] ?? null,
                'quote'             => $data['quote'] ?? null,
                'hiker_name'        => $data['hiker_name'],
                'hiked_on'          => $data['hiked_on'],
                'photo_path'        => $path,
                'photo_public'      => $data['photo_public'],
                'photo_lat'         => $exif['lat'],
                'photo_lng'         => $exif['lng'],
                'photo_taken_at'    => $exif['taken_at'],
                'photo_distance_km' => $exif['lat'] === null || ! $route ? null : $this->distanceToRoute($route, $exif['lat'], $exif['lng']),
                'status'            => Certificate::PENDING,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    public function delete(Certificate $certificate): void
    {
        Storage::disk('public')->delete($certificate->photo_path);
        $certificate->delete();
    }

    /** Letters and digits that are hard to mix up when read aloud or typed (no 0/O, 1/I). */
    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = 'RS-';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }

    /**
     * Place and time the camera wrote into the photo. Many photos have none
     * (chat apps and screenshots drop it), and it can be edited, so it is a hint only.
     *
     * @return array{lat: ?float, lng: ?float, taken_at: ?Carbon}
     */
    public function exif(string $file): array
    {
        $none = ['lat' => null, 'lng' => null, 'taken_at' => null];
        if (! function_exists('exif_read_data')) {
            return $none;
        }
        $exif = @exif_read_data($file);
        if (! is_array($exif)) {
            return $none;
        }

        $lat = $this->degrees($exif['GPSLatitude'] ?? null, $exif['GPSLatitudeRef'] ?? null);
        $lng = $this->degrees($exif['GPSLongitude'] ?? null, $exif['GPSLongitudeRef'] ?? null);
        if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) {
            $lat = $lng = null;
        }

        $takenAt = null;
        $raw = $exif['DateTimeOriginal'] ?? null;
        if (is_string($raw) && preg_match('/^\d{4}:\d{2}:\d{2} \d{2}:\d{2}:\d{2}$/', $raw)) {
            try {
                $takenAt = Carbon::createFromFormat('Y:m:d H:i:s', $raw);
            } catch (\Throwable) {
                $takenAt = null;
            }
        }

        return ['lat' => $lat === null ? null : round($lat, 6), 'lng' => $lng === null ? null : round($lng, 6), 'taken_at' => $takenAt];
    }

    /** EXIF stores degrees, minutes, seconds as fractions ("7/1", "27/1", "1234/100"). */
    private function degrees(mixed $parts, mixed $ref): ?float
    {
        if (! is_array($parts) || count($parts) !== 3) {
            return null;
        }
        $values = [];
        foreach ($parts as $part) {
            [$a, $b] = array_pad(explode('/', (string) $part, 2), 2, '1');
            if (! is_numeric($a) || ! is_numeric($b) || (float) $b == 0.0) {
                return null;
            }
            $values[] = (float) $a / (float) $b;
        }
        $degrees = $values[0] + $values[1] / 60 + $values[2] / 3600;

        return in_array(strtoupper((string) $ref), ['S', 'W'], true) ? -$degrees : $degrees;
    }

    /** Kilometres from a point to the nearest point of the route's track, or null without a track. */
    public function distanceToRoute(HikingRoute $route, float $lat, float $lng): ?float
    {
        $nearest = null;
        foreach ((array) $route->route_coordinates as $point) {
            if (! is_array($point) || ! isset($point[0], $point[1])) {
                continue;
            }
            $km = $this->haversine($lat, $lng, (float) $point[0], (float) $point[1]);
            $nearest = $nearest === null ? $km : min($nearest, $km);
        }

        return $nearest === null ? null : round($nearest, 2);
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
