<?php

namespace App\Http\Controllers\Penilai;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReturnEvidenceRequest;
use App\Http\Requests\VerifyEvidenceRequest;
use App\Models\Evidence;
use App\Models\User;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function show(Evidence $evidence): View
    {
        $evidence->load(['student', 'indicator', 'verifier']);

        return view('penilai.show', [
            'evidence' => $evidence,
        ]);
    }

    public function verify(
        VerifyEvidenceRequest $request,
        Evidence $evidence,
        EvaluationService $evaluationService
    ): RedirectResponse {
        $evidence->load(['student', 'indicator']);

        $evidence->update([
            'score' => (int) $request->validated('score'),
            'notes' => $request->validated('notes'),
            'status' => Evidence::STATUS_TERVERIFIKASI,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $evaluationService->evaluateStudent($evidence->student);

        return redirect()
            ->route('penilai.dashboard')
            ->with('sakuga_done', "verify-{$evidence->id}")
            ->with('sakuga_toast', "Bukti {$evidence->indicator->code} ({$evidence->student->name}) diverifikasi dengan skor {$evidence->score}.");
    }

    public function returnForRevision(
        ReturnEvidenceRequest $request,
        Evidence $evidence,
        EvaluationService $evaluationService
    ): RedirectResponse {
        $evidence->load(['student', 'indicator']);

        $evidence->update([
            'status' => Evidence::STATUS_BELUM_TERSEDIA,
            'score' => null,
            'notes' => $request->validated('notes'),
            'verified_by' => null,
            'verified_at' => null,
        ]);

        $evaluationService->evaluateStudent($evidence->student);

        return redirect()
            ->route('penilai.dashboard')
            ->with('sakuga_toast', "Bukti {$evidence->indicator->code} dikembalikan ke mahasiswa untuk perbaikan.");
    }

    public function evaluateStudent(User $student, EvaluationService $evaluationService): RedirectResponse
    {
        if ($student->role !== User::ROLE_MAHASISWA) {
            abort(404);
        }

        $evaluation = $evaluationService->evaluateStudent($student);

        return redirect()
            ->route('penilai.dashboard')
            ->with('sakuga_toast', "Evaluasi {$student->name} ({$evaluation->case_id}): {$evaluation->final_category}.");
    }
}
