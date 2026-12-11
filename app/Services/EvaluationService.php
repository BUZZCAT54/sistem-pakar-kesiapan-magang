<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\InferenceTrace;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EvaluationService
{
    public function __construct(
        private readonly ForwardChainingService $engine,
        private readonly RuleManagementService $ruleManager
    ) {}

    public function evaluateStudent(User $student, ?string $ruleVersion = null): Evaluation
    {
        $version = $ruleVersion ?? $this->ruleManager->activeVersion();

        $indicators = Indicator::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $rules = Rule::query()
            ->where('version', $version)
            ->orderBy('priority')
            ->get();

        if ($rules->isEmpty()) {
            throw new RuntimeException("Tidak ada aturan ditemukan untuk versi {$version}.");
        }

        $evidences = Evidence::query()
            ->where('user_id', $student->id)
            ->with('indicator')
            ->get()
            ->keyBy(fn (Evidence $ev) => $ev->indicator->code);

        $evidencesByCode = [];
        foreach ($evidences as $code => $ev) {
            $evidencesByCode[$code] = [
                'status' => $ev->status,
                'score' => $ev->score,
            ];
        }

        $recommendationsByCode = Recommendation::query()
            ->with('indicator')
            ->get()
            ->groupBy(fn (Recommendation $r) => $r->indicator->code)
            ->map(fn ($group) => $group->map(fn (Recommendation $r) => [
                'id' => $r->id,
                'indicator_code' => $r->indicator->code,
                'title' => $r->title,
                'action_steps' => $r->action_steps,
            ])->values()->all())
            ->all();

        $indicatorPayload = $indicators->map(fn (Indicator $ind) => [
            'id' => $ind->id,
            'code' => $ind->code,
            'name' => $ind->name,
            'category' => $ind->category,
            'min_score' => $ind->min_score,
            'is_active' => $ind->is_active,
        ])->all();

        $rulePayload = $rules->map(fn (Rule $r) => [
            'id' => $r->id,
            'rule_code' => $r->rule_code,
            'version' => $r->version,
            'rule_type' => $r->rule_type,
            'priority' => $r->priority,
            'condition_json' => $r->condition_json,
            'conclusion_category' => $r->conclusion_category,
            'conclusion_detail' => $r->conclusion_detail,
        ])->all();

        $result = $this->engine->evaluate(
            $indicatorPayload,
            $evidencesByCode,
            $version,
            $rulePayload,
            $recommendationsByCode
        );

        return DB::transaction(function () use ($student, $indicators, $evidences, $result, $version): Evaluation {
            Evaluation::query()
                ->where('user_id', $student->id)
                ->where('is_latest', true)
                ->update(['is_latest' => false]);

            $snapshot = $this->buildInitialSnapshot($indicators, $evidences);

            $evaluation = Evaluation::create([
                'case_id' => null,
                'user_id' => $student->id,
                'rule_version' => $version,
                'final_category' => $result['final_category'],
                'final_detail' => $result['final_detail'],
                'evidence_snapshot_json' => $snapshot,
                'is_latest' => true,
                'created_at' => now(),
            ]);

            $caseId = 'CASE-'.str_pad((string) $evaluation->id, 3, '0', STR_PAD_LEFT);
            $snapshot = $this->archiveEvidenceFiles($caseId, $indicators, $evidences, $snapshot);

            $evaluation->update([
                'case_id' => $caseId,
                'evidence_snapshot_json' => $snapshot,
            ]);

            foreach ($result['traces'] as $trace) {
                if (! empty($trace['rule_id'])) {
                    InferenceTrace::create([
                        'evaluation_id' => $evaluation->id,
                        'rule_id' => $trace['rule_id'],
                        'matched_facts_json' => $trace['matched_facts'],
                        'created_at' => now(),
                    ]);
                }
            }

            return $evaluation->fresh(['traces.rule', 'student']);
        });
    }

    /**
     * @param  Collection<int, Indicator>  $indicators
     * @param  Collection<string, Evidence>  $evidences
     * @return array<string, array<string, mixed>>
     */
    private function buildInitialSnapshot($indicators, $evidences): array
    {
        $snapshot = [];
        foreach ($indicators as $indicator) {
            /** @var Evidence|null $ev */
            $ev = $evidences->get($indicator->code);
            $snapshot[$indicator->code] = [
                'code' => $indicator->code,
                'name' => $indicator->name,
                'category' => $indicator->category,
                'min_score' => $indicator->min_score,
                'status' => $ev?->status ?? Evidence::STATUS_BELUM_TERSEDIA,
                'score' => ($ev && $ev->status === Evidence::STATUS_TERVERIFIKASI) ? $ev->score : null,
                'notes' => $ev?->notes,
                'has_file' => (bool) ($ev?->file_path && Storage::disk('private_evidences')->exists($ev->file_path)),
                'has_url' => filled($ev?->file_url),
                'snapshot_file_path' => null,
                'snapshot_ext' => null,
                'mime_type' => $ev?->mime_type,
            ];
        }

        return $snapshot;
    }

    /**
     * Copy uploaded files into an immutable snapshot folder per case_id so student re-uploads
     * never overwrite or corrupt historical blind validation artifacts.
     *
     * @param  Collection<int, Indicator>  $indicators
     * @param  Collection<string, Evidence>  $evidences
     * @param  array<string, array<string, mixed>>  $snapshot
     * @return array<string, array<string, mixed>>
     */
    private function archiveEvidenceFiles(string $caseId, $indicators, $evidences, array $snapshot): array
    {
        $privateDisk = Storage::disk('private_evidences');
        $archiveDisk = Storage::disk('evaluation_snapshots');

        foreach ($indicators as $indicator) {
            /** @var Evidence|null $ev */
            $ev = $evidences->get($indicator->code);
            if (! $ev || ! $ev->file_path || ! $privateDisk->exists($ev->file_path)) {
                continue;
            }

            $ext = strtolower(pathinfo($ev->file_path, PATHINFO_EXTENSION) ?: 'bin');
            $targetPath = "{$caseId}/{$indicator->code}.{$ext}";
            $contents = $privateDisk->get($ev->file_path);

            if ($contents !== null) {
                $archiveDisk->put($targetPath, $contents);
                $snapshot[$indicator->code]['snapshot_file_path'] = $targetPath;
                $snapshot[$indicator->code]['snapshot_ext'] = $ext;
                $snapshot[$indicator->code]['has_file'] = true;
            }
        }

        return $snapshot;
    }
}
