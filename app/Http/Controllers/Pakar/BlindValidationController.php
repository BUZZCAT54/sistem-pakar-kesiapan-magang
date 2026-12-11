<?php

namespace App\Http\Controllers\Pakar;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlindJudgmentRequest;
use App\Http\Requests\StoreDiscrepancyNotesRequest;
use App\Models\Evaluation;
use App\Models\ExpertValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BlindValidationController extends Controller
{
    public function index(Request $request): View
    {
        $expert = $request->user();

        $cases = Evaluation::query()
            ->where('is_latest', true)
            ->where('final_category', '!=', Evaluation::CATEGORY_BELUM_DAPAT_DINILAI)
            ->with([
                'expertValidations' => fn ($q) => $q->where('expert_id', $expert->id),
            ])
            ->orderBy('case_id')
            ->get()
            ->map(function (Evaluation $eval): array {
                $val = $eval->expertValidations->first();

                return [
                    'case_id' => $eval->case_id,
                    'rule_version' => $eval->rule_version,
                    'created_at' => $eval->created_at,
                    'validation_status' => $val?->validation_status ?? 'unvalidated',
                    'expert_category' => $val?->expert_category,
                ];
            });

        return view('pakar.index', [
            'cases' => $cases,
        ]);
    }

    public function show(Request $request, string $caseId): View
    {
        $evaluation = $this->findEligibleCase($caseId);
        $validation = ExpertValidation::query()
            ->where('evaluation_id', $evaluation->id)
            ->where('expert_id', $request->user()->id)
            ->first();

        $indicators = [];
        foreach (($evaluation->evidence_snapshot_json ?? []) as $code => $item) {
            $indicators[] = [
                'code' => $item['code'] ?? $code,
                'name' => $item['name'] ?? $code,
                'category' => $item['category'] ?? 'teknis',
                'min_score' => $item['min_score'] ?? 70,
                'score' => $item['score'] ?? null,
                'notes' => $item['notes'] ?? null,
                'has_snapshot_file' => ! empty($item['snapshot_file_path'])
                    && Storage::disk('evaluation_snapshots')->exists($item['snapshot_file_path']),
                'has_url' => (bool) ($item['has_url'] ?? false),
            ];
        }

        $revealed = $validation !== null && $validation->is_expert_locked;
        if ($revealed) {
            $evaluation->load('traces.rule');
        }

        return view('pakar.show', [
            'caseId' => $evaluation->case_id,
            'ruleVersion' => $evaluation->rule_version,
            'evaluatedAt' => $evaluation->created_at,
            'indicators' => $indicators,
            'validation' => $validation,
            'revealed' => $revealed,
            'systemCategory' => $revealed ? $evaluation->final_category : null,
            'systemDetail' => $revealed ? $evaluation->final_detail : null,
            'traces' => $revealed ? $evaluation->traces : collect(),
        ]);
    }

    public function storeJudgment(StoreBlindJudgmentRequest $request, string $caseId): RedirectResponse
    {
        $evaluation = $this->findEligibleCase($caseId);
        $expert = $request->user();

        $existing = ExpertValidation::query()
            ->where('evaluation_id', $evaluation->id)
            ->where('expert_id', $expert->id)
            ->first();

        if ($existing && $existing->is_expert_locked) {
            abort(403, 'Keputusan pakar sudah dikunci permanen dan tidak dapat diubah.');
        }

        $expertCategory = (string) $request->validated('expert_category');
        $matchesSystem = $expertCategory === $evaluation->final_category;

        ExpertValidation::create([
            'evaluation_id' => $evaluation->id,
            'expert_id' => $expert->id,
            'expert_category' => $expertCategory,
            'is_expert_locked' => true,
            'discrepancy_notes' => null,
            'validation_status' => $matchesSystem
                ? ExpertValidation::STATUS_COMPLETED
                : ExpertValidation::STATUS_PENDING_NOTES,
        ]);

        return redirect()
            ->route('pakar.cases.show', $evaluation->case_id)
            ->with('status', $matchesSystem
                ? 'Keputusan pakar tersimpan dan sesuai dengan hasil sistem.'
                : 'Keputusan pakar dikunci. Karena berbeda dengan sistem, lengkapi catatan alasan di bawah.');
    }

    public function storeDiscrepancyNotes(StoreDiscrepancyNotesRequest $request, string $caseId): RedirectResponse
    {
        $evaluation = $this->findEligibleCase($caseId);
        $validation = ExpertValidation::query()
            ->where('evaluation_id', $evaluation->id)
            ->where('expert_id', $request->user()->id)
            ->firstOrFail();

        $validation->update([
            'discrepancy_notes' => $request->validated('discrepancy_notes'),
            'validation_status' => ExpertValidation::STATUS_COMPLETED,
        ]);

        return redirect()
            ->route('pakar.cases.show', $evaluation->case_id)
            ->with('status', 'Catatan ketidaksesuaian berhasil disimpan.');
    }

    public function downloadSnapshot(string $caseId, string $indicatorCode): StreamedResponse
    {
        $evaluation = $this->findEligibleCase($caseId);
        $entry = $evaluation->evidence_snapshot_json[$indicatorCode] ?? null;

        $path = $entry['snapshot_file_path'] ?? null;
        $disk = Storage::disk('evaluation_snapshots');

        if (! $path || ! $disk->exists($path)) {
            abort(404, 'Arsip berkas tidak tersedia untuk indikator ini.');
        }

        $ext = strtolower((string) ($entry['snapshot_ext'] ?? pathinfo($path, PATHINFO_EXTENSION) ?: 'bin'));
        $anonFilename = "{$evaluation->case_id}_{$indicatorCode}.{$ext}";

        return $disk->download($path, $anonFilename, [
            'Content-Type' => $entry['mime_type'] ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function findEligibleCase(string $caseId): Evaluation
    {
        return Evaluation::query()
            ->where('case_id', $caseId)
            ->where('final_category', '!=', Evaluation::CATEGORY_BELUM_DAPAT_DINILAI)
            ->firstOrFail();
    }
}
