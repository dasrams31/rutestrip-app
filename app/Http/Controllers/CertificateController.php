<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\HikingRoute;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Hike certificates for hikers: the landing page that explains them, the request
 * page (signed-in, with a photo) with the hiker's own list, the code check, and the
 * public certificate page. Review: Admin\AdminCertificateController.
 */
class CertificateController extends Controller
{
    /** How many of the newest certificates the landing page shows; it needs WALL_MIN to show any. */
    public const WALL_SIZE = 8;
    public const WALL_MIN = 3;

    public function index()
    {
        $user = Auth::user();

        return view('certificates.landing', [
            'mineCount' => $user ? Certificate::where('user_id', $user->id)->count() : 0,
        ]);
    }

    /** GET /terbaru: what the moving wall (certificates._wall) shows; it asks again every minute. */
    public function latest()
    {
        return response()->json(['certificates' => self::latestIssued()])
            ->header('Cache-Control', 'public, max-age=30')
            ->header('Access-Control-Allow-Origin', '*'); // public list; the home page on the main host reads it too
    }

    /**
     * The newest issued certificates whose hiker chose to show the photo. Only what
     * the public certificate page already shows.
     */
    public static function latestIssued(): array
    {
        return Certificate::where('status', Certificate::APPROVED)
            ->where('photo_public', true)
            ->orderByDesc('reviewed_at')->orderByDesc('id')
            ->take(self::WALL_SIZE)->get()
            ->map(fn (Certificate $c) => [
                'code'  => $c->code,
                'url'   => route('certificates.show', $c),
                'name'  => $c->hiker_name,
                'route' => $c->route_name,
                'date'  => $c->hiked_on->translatedFormat('j F Y'),
                'quote' => $c->quote,
                'photo' => $c->photoUrl(),
            ])->all();
    }

    /** GET /c/{code}/unduh?format=png|pdf: the issued certificate as a file. */
    public function download(Request $request, Certificate $certificate, \App\Services\CertificateImage $image)
    {
        abort_unless($certificate->isApproved(), 404);

        $pdf = $request->query('format') === 'pdf';
        $name = 'sertifikat-rutestrip-' . $certificate->code . ($pdf ? '.pdf' : '.png');

        return response($pdf ? $image->pdf($certificate) : $image->png($certificate), 200, [
            'Content-Type'        => $pdf ? 'application/pdf' : 'image/png',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control'       => 'private, no-store',
            'X-Robots-Tag'        => 'noindex',
        ]);
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            $request->session()->put('url.intended', route('certificates.create'));
        }

        return view('certificates.create', [
            'user'   => $user,
            'routes' => $user ? HikingRoute::orderBy('name')->get(['id', 'name']) : collect(),
            'mine'   => $user ? Certificate::where('user_id', $user->id)->latest('id')->get() : collect(),
            'hiking' => $user ? app(\App\Services\BadgeService::class)->forUser($user) : null,
        ]);
    }

    public function store(Request $request, CertificateService $certificates): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'hiking_route_id' => ['required', 'regex:/^(\d+|custom)$/'],
            'mountain_name'   => 'required_if:hiking_route_id,custom|nullable|string|max:80',
            'trail_name'      => 'nullable|string|max:80',
            'summit_elevation_m' => 'nullable|integer|min:1|max:8849',
            'team_name'       => 'nullable|string|max:60',
            'quote'           => 'nullable|string|max:160',
            'hiker_name'      => 'required|string|max:80',
            'hiked_on'        => 'required|date|after_or_equal:2000-01-01|before_or_equal:today',
            'photo'           => 'required|file',
            'statement'       => 'accepted',
        ], [
            'hiking_route_id.required' => __('Pilih jalur yang kamu daki.'),
            'hiking_route_id.regex'    => __('Pilih jalur yang kamu daki.'),
            'mountain_name.required_if' => __('Tulis nama gunungnya.'),
            'summit_elevation_m.integer' => __('Tulis ketinggian dalam angka bulat, tanpa titik atau satuan.'),
            'summit_elevation_m.min'   => __('Ketinggian minimal 1 mdpl.'),
            'summit_elevation_m.max'   => __('Ketinggian maksimal 8.849 mdpl.'),
            'quote.max'                => __('Kutipan maksimal :max karakter.'),
            'hiker_name.required'      => __('Isi nama yang ditulis di sertifikat.'),
            'hiked_on.required'        => __('Isi tanggal pendakian.'),
            'hiked_on.before_or_equal' => __('Tanggal pendakian tidak boleh di masa depan.'),
            'hiked_on.after_or_equal'  => __('Tanggal pendakian terlalu lama.'),
            'photo.required'           => __('Unggah foto dirimu di gunung itu.'),
            'statement.accepted'       => __('Centang pernyataan ini untuk melanjutkan.'),
        ]);

        // One line of plain text each: line breaks and runs of spaces collapse, empty becomes null.
        $clean = fn (?string $value) => ($value = trim(preg_replace('/\s+/u', ' ', (string) $value))) === '' ? null : $value;

        $custom = $data['hiking_route_id'] === 'custom';
        $route = $custom ? null : HikingRoute::find((int) $data['hiking_route_id']);
        if (! $custom && ! $route) {
            throw ValidationException::withMessages(['hiking_route_id' => __('Jalur itu tidak ditemukan.')]);
        }
        if ($custom && $clean($data['mountain_name'] ?? null) === null) {
            throw ValidationException::withMessages(['mountain_name' => __('Tulis nama gunungnya.')]);
        }
        if (Certificate::where('user_id', $user->id)->where('status', Certificate::PENDING)->count() >= Certificate::MAX_PENDING) {
            throw ValidationException::withMessages(['photo' => __('Masih ada :count pengajuan yang menunggu ditinjau. Tunggu hasilnya dulu.', ['count' => Certificate::MAX_PENDING])]);
        }

        $certificates->request($user, $route, [
            'hiker_name'   => $clean($data['hiker_name']),
            'hiked_on'     => $data['hiked_on'],
            'photo_public' => $request->boolean('photo_public'),
            'mountain_name' => $clean($data['mountain_name'] ?? null),
            'trail_name'   => $clean($data['trail_name'] ?? null),
            'summit_elevation_m' => isset($data['summit_elevation_m']) ? (int) $data['summit_elevation_m'] : null,
            'team_name'    => $clean($data['team_name'] ?? null),
            'quote'        => $clean($data['quote'] ?? null),
        ], $request->file('photo'));

        return redirect()->route('certificates.create')->with('success', __('Pengajuan terkirim. Sertifikat terbit setelah admin meninjau fotomu.'));
    }

    /** Code check from the landing page: a code or a pasted certificate link. Only issued certificates are found. */
    public function check(Request $request): RedirectResponse
    {
        $code = strtoupper(preg_replace('/\s+/u', '', (string) $request->query('kode')));
        if (str_contains($code, '/')) {
            $code = basename(rtrim($code, '/'));
        }
        if ($code !== '' && ! str_starts_with($code, 'RS-')) {
            $code = 'RS-' . $code;
        }

        $certificate = $code !== '' && strlen($code) <= 20
            ? Certificate::where('code', $code)->where('status', Certificate::APPROVED)->first()
            : null;
        if ($certificate) {
            return redirect()->route('certificates.show', $certificate);
        }

        return redirect()->to(route('certificates.index') . '#cek')->withInput()->withErrors([
            'kode' => $code === ''
                ? __('Isi kode sertifikatnya.')
                : __('Kode itu tidak ada di daftar sertifikat yang diterbitkan RuteStrip. Periksa lagi penulisannya.'),
        ]);
    }

    /** Approved: public. Waiting or rejected: only the owner and admins. */
    public function show(Certificate $certificate)
    {
        $viewer = Auth::user();
        $own = $viewer && ($viewer->id === $certificate->user_id || $viewer->isAdmin());
        abort_unless($certificate->isApproved() || $own, 404);

        return view('certificates.show', [
            'certificate' => $certificate,
            'route'       => $certificate->route,
            'own'         => $viewer && $viewer->id === $certificate->user_id,
            'badges'      => $certificate->isApproved() && $certificate->user
                ? array_values(array_filter(app(\App\Services\BadgeService::class)->forUser($certificate->user)['badges'], fn ($b) => $b['earned']))
                : [],
        ]);
    }

    public function destroy(Request $request, Certificate $certificate, CertificateService $certificates): RedirectResponse
    {
        abort_unless($request->user()->id === $certificate->user_id, 404);
        $certificates->delete($certificate);

        return redirect()->route('certificates.create')->with('success', __('Sertifikat dihapus.'));
    }
}
