<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrailReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** /admin/laporan-jalur: trail condition reports waiting for a decision, and the latest decisions. */
class AdminTrailReportController extends Controller
{
    public function index()
    {
        return view('admin.trail-reports', [
            'pending' => TrailReport::with(['user:id,name', 'route:id,name'])->where('status', TrailReport::PENDING)->oldest('id')->get(),
            'decided' => TrailReport::with(['user:id,name', 'route:id,name'])->where('status', '!=', TrailReport::PENDING)->latest('reviewed_at')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, TrailReport $report): RedirectResponse
    {
        return $this->decide($request, $report, TrailReport::APPROVED, null, __('Laporan ditampilkan di halaman jalur.'));
    }

    public function reject(Request $request, TrailReport $report): RedirectResponse
    {
        $data = $request->validate(['review_note' => 'required|string|max:300'], [
            'review_note.required' => __('Tulis alasan penolakan supaya pendaki tahu apa yang kurang.'),
        ]);

        return $this->decide($request, $report, TrailReport::REJECTED, $data['review_note'], __('Laporan ditolak.'));
    }

    /** Take a decided report down again, for one that turned out wrong. */
    public function destroy(TrailReport $report): RedirectResponse
    {
        $report->delete();

        return redirect()->route('admin.trail-reports')->with('success', __('Laporan dihapus.'));
    }

    private function decide(Request $request, TrailReport $report, string $status, ?string $note, string $message): RedirectResponse
    {
        if ($report->status !== TrailReport::PENDING) {
            return redirect()->route('admin.trail-reports')->with('error', __('Laporan ini sudah diputuskan.'));
        }

        $report->update(['status' => $status, 'review_note' => $note, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return redirect()->route('admin.trail-reports')->with('success', $message);
    }
}
