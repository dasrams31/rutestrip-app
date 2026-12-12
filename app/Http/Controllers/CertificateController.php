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
    public function index()
    {
        $user = Auth::user();

        return view('certificates.landing', [
            'mineCount' => $user ? Certificate::where('user_id', $user->id)->count() : 0,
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
        ]);
    }

    public function store(Request $request, CertificateService $certificates): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'hiking_route_id' => 'required|integer',
            'hiker_name'      => 'required|string|max:80',
            'hiked_on'        => 'required|date|after_or_equal:2000-01-01|before_or_equal:today',
            'photo'           => 'required|file',
            'statement'       => 'accepted',
        ], [
            'hiking_route_id.required' => __('Pilih jalur yang kamu daki.'),
            'hiker_name.required'      => __('Isi nama yang ditulis di sertifikat.'),
            'hiked_on.required'        => __('Isi tanggal pendakian.'),
            'hiked_on.before_or_equal' => __('Tanggal pendakian tidak boleh di masa depan.'),
            'hiked_on.after_or_equal'  => __('Tanggal pendakian terlalu lama.'),
            'photo.required'           => __('Unggah foto dirimu di gunung itu.'),
            'statement.accepted'       => __('Centang pernyataan ini untuk melanjutkan.'),
        ]);

        $route = HikingRoute::find($data['hiking_route_id']);
        if (! $route) {
            throw ValidationException::withMessages(['hiking_route_id' => __('Jalur itu tidak ditemukan.')]);
        }
        if (Certificate::where('user_id', $user->id)->where('status', Certificate::PENDING)->count() >= Certificate::MAX_PENDING) {
            throw ValidationException::withMessages(['photo' => __('Masih ada :count pengajuan yang menunggu ditinjau. Tunggu hasilnya dulu.', ['count' => Certificate::MAX_PENDING])]);
        }

        $certificates->request($user, $route, [
            'hiker_name'   => trim(preg_replace('/\s+/u', ' ', $data['hiker_name'])),
            'hiked_on'     => $data['hiked_on'],
            'photo_public' => $request->boolean('photo_public'),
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
        ]);
    }

    public function destroy(Request $request, Certificate $certificate, CertificateService $certificates): RedirectResponse
    {
        abort_unless($request->user()->id === $certificate->user_id, 404);
        $certificates->delete($certificate);

        return redirect()->route('certificates.create')->with('success', __('Sertifikat dihapus.'));
    }
}
