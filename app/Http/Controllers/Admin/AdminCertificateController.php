<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** /admin/sertifikat: certificate requests waiting for a decision, and the latest decisions. */
class AdminCertificateController extends Controller
{
    public function index()
    {
        return view('admin.certificates', [
            'pending' => Certificate::with(['user:id,name,email', 'route:id,name'])->where('status', Certificate::PENDING)->oldest('id')->get(),
            'decided' => Certificate::with('user:id,name')->where('status', '!=', Certificate::PENDING)->latest('reviewed_at')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, Certificate $certificate): RedirectResponse
    {
        return $this->decide($request, $certificate, Certificate::APPROVED, null, __('Sertifikat :code diterbitkan.', ['code' => $certificate->code]));
    }

    public function reject(Request $request, Certificate $certificate): RedirectResponse
    {
        $data = $request->validate(['review_note' => 'required|string|max:300'], [
            'review_note.required' => __('Tulis alasan penolakan supaya pendaki tahu apa yang kurang.'),
        ]);

        return $this->decide($request, $certificate, Certificate::REJECTED, $data['review_note'], __('Pengajuan :code ditolak.', ['code' => $certificate->code]));
    }

    private function decide(Request $request, Certificate $certificate, string $status, ?string $note, string $message): RedirectResponse
    {
        if ($certificate->status !== Certificate::PENDING) {
            return redirect()->route('admin.certificates')->with('error', __('Pengajuan ini sudah diputuskan.'));
        }

        $certificate->update([
            'status'      => $status,
            'review_note' => $note,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.certificates')->with('success', $message);
    }
}
