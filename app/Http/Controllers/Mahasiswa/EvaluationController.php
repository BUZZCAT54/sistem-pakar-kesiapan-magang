<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Indicator;
use App\Models\Recommendation;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function show(Request $request, EvaluationService $evaluationService): View
    {
        $student = $request->user();

        $evaluation = Evaluation::query()
            ->where('user_id', $student->id)
            ->where('is_latest', true)
            ->with('traces.rule')
            ->first();

        if (! $evaluation) {
            $evaluation = $evaluationService->evaluateStudent($student);
        }

        $failedCodes = collect($evaluation->evidence_snapshot_json ?? [])
            ->filter(fn (array $item) => ($item['status'] ?? '') === 'terverifikasi' && ($item['score'] ?? 0) < ($item['min_score'] ?? 70))
            ->keys()
            ->values()
            ->all();

        $recommendations = collect();
        if ($evaluation->final_category !== Evaluation::CATEGORY_BELUM_DAPAT_DINILAI && ! empty($failedCodes)) {
            $indicatorIds = Indicator::whereIn('code', $failedCodes)->pluck('id');
            $recommendations = Recommendation::query()
                ->whereIn('indicator_id', $indicatorIds)
                ->with('indicator')
                ->get();
        }

        return view('mahasiswa.evaluations', [
            'evaluation' => $evaluation,
            'recommendations' => $recommendations,
        ]);
    }

    public function run(Request $request, EvaluationService $evaluationService): RedirectResponse
    {
        $evaluation = $evaluationService->evaluateStudent($request->user());

        return redirect()
            ->route('mahasiswa.evaluations.show')
            ->with('sakuga_done', 'run-evaluation')
            ->with('sakuga_toast', "Evaluasi {$evaluation->case_id} selesai: {$evaluation->final_category}.");
    }
}
