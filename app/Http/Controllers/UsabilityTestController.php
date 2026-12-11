<?php

namespace App\Http\Controllers;

use App\Models\SusResponse;
use App\Models\UsabilityTest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsabilityTestController extends Controller
{
    public function create(): View
    {
        return view('evaluation.usability-test', [
            'tasks' => UsabilityTest::tasks(),
            'statements' => UsabilityTest::susStatements(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'respondent_name' => 'required|string|max:255',
            'age' => 'nullable|integer|min:10|max:99',
            'experience' => ['required', Rule::in(UsabilityTest::EXPERIENCE)],
            'name_consent' => 'nullable|boolean',
            'offline_answer' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
        ];
        foreach (array_keys(UsabilityTest::tasks()) as $key) {
            $rules["tasks.$key.result"] = ['required', Rule::in(UsabilityTest::RESULTS)];
            $rules["tasks.$key.seconds"] = 'nullable|integer|min:0|max:3600';
            $rules["tasks.$key.note"] = 'nullable|string|max:1000';
        }
        foreach (range(1, 10) as $i) {
            $rules['q' . $i] = 'required|integer|min:1|max:5';
        }

        $data = $request->validate($rules);

        UsabilityTest::create(array_merge($data, [
            'name_consent' => $request->boolean('name_consent'),
            'score' => SusResponse::calculateScore($data),
            'submitted_at' => now(),
        ]));

        return redirect()->route('usability.create')
            ->with('success', __('Terima kasih, jawabanmu sudah kami simpan.'));
    }

    public function index(): View
    {
        $responses = UsabilityTest::oldest('submitted_at')->get();
        $count = $responses->count();

        $perTask = [];
        foreach (UsabilityTest::tasks() as $key => $task) {
            $rows = $responses->map(fn ($r) => $r->tasks[$key] ?? [])->filter();
            $times = $rows->pluck('seconds')->filter(fn ($s) => $s !== null && $s !== '');
            $perTask[$key] = [
                'text' => $task['text'],
                'flow' => $task['flow'],
                'berhasil' => $rows->where('result', 'berhasil')->count(),
                'dibantu' => $rows->where('result', 'dibantu')->count(),
                'gagal' => $rows->where('result', 'gagal')->count(),
                'avg_seconds' => $times->isEmpty() ? null : round($times->avg()),
            ];
        }

        return view('admin.usability-tests', [
            'responses' => $responses,
            'count' => $count,
            'perTask' => $perTask,
            'avgScore' => $count ? round($responses->avg('score'), 1) : null,
        ]);
    }

    public function export(): StreamedResponse
    {
        $keys = array_keys(UsabilityTest::tasks());

        return response()->streamDownload(function () use ($keys) {
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');

            $head = ['id', 'nama', 'boleh_cantumkan_nama', 'usia', 'pengalaman'];
            foreach ($keys as $k) {
                array_push($head, $k . '_hasil', $k . '_detik', $k . '_catatan');
            }
            fputcsv($out, array_merge($head, ['q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'skor_sus', 'jawaban_tanpa_sinyal', 'catatan', 'dikirim']));

            foreach (UsabilityTest::oldest('submitted_at')->get() as $r) {
                $row = [$r->id, $r->respondent_name, $r->name_consent ? 'ya' : 'tidak', $r->age, $r->experience];
                foreach ($keys as $k) {
                    $t = $r->tasks[$k] ?? [];
                    array_push($row, $t['result'] ?? '', $t['seconds'] ?? '', $t['note'] ?? '');
                }
                foreach (range(1, 10) as $i) {
                    $row[] = $r->{'q' . $i};
                }
                fputcsv($out, array_merge($row, [$r->score, $r->offline_answer, $r->notes, $r->submitted_at?->toDateTimeString()]));
            }
            fclose($out);
        }, 'uji_kegunaan_' . now()->format('Ymd_His') . '.csv');
    }
}
