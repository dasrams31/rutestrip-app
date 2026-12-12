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
 * Hike certificates for hikers: the page that explains them and takes a request
 * (signed-in, with a photo), the hiker's own list, and the public certificate
 * page that anyone can use to check a code. Review: Admin\AdminCertificateController.
 */
class CertificateController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            $request->session()->put('url.intended', route('certificates.index'));
        }

        return view('certificates.index', [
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

        return redirect()->route('certificates.index')->with('success', __('Pengajuan terkirim. Sertifikat terbit setelah admin meninjau fotomu.'));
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

        return redirect()->route('certificates.index')->with('success', __('Sertifikat dihapus.'));
    }
}
