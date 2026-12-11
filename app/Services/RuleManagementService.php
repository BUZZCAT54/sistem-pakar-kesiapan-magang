<?php

namespace App\Services;

use App\Exceptions\FrozenRuleVersionException;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Recommendation;
use App\Models\Rule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RuleManagementService
{
    public function __construct(
        private readonly ForwardChainingService $engine
    ) {}

    public function activeVersion(): string
    {
        $active = Rule::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->value('version');

        if ($active) {
            return (string) $active;
        }

        $fallback = Rule::query()
            ->orderByDesc('is_frozen')
            ->orderByDesc('id')
            ->value('version');

        if (! $fallback) {
            throw new RuntimeException('Belum ada versi aturan tersimpan di basis pengetahuan.');
        }

        return (string) $fallback;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function versionsSummary(): array
    {
        $versions = Rule::query()
            ->select('version')
            ->distinct()
            ->orderBy('version')
            ->pluck('version');

        $summary = [];
        foreach ($versions as $version) {
            $rows = Rule::query()
                ->where('version', $version)
                ->with('approvedByExpert')
                ->orderBy('priority')
                ->get();

            $first = $rows->first();
            $summary[] = [
                'version' => $version,
                'rule_count' => $rows->count(),
                'is_active' => $rows->contains(fn (Rule $r) => $r->is_active),
                'is_frozen' => $rows->every(fn (Rule $r) => $r->is_frozen),
                'frozen_at' => $first?->frozen_at,
                'approved_by_expert' => $first?->approvedByExpert?->name,
                'expert_approved_at' => $first?->expert_approved_at,
                'expert_approval_notes' => $first?->expert_approval_notes,
            ];
        }

        return $summary;
    }

    /**
     * @return Collection<int, Rule>
     */
    public function cloneVersion(string $sourceVersion, string $newVersion): Collection
    {
        $newVersion = trim($newVersion);
        if ($newVersion === '') {
            throw new InvalidArgumentException('Nama versi baru wajib diisi.');
        }

        if (Rule::where('version', $newVersion)->exists()) {
            throw new InvalidArgumentException("Versi aturan {$newVersion} sudah ada.");
        }

        $sourceRules = Rule::query()
            ->where('version', $sourceVersion)
            ->orderBy('priority')
            ->get();

        if ($sourceRules->isEmpty()) {
            throw new RuntimeException("Versi sumber {$sourceVersion} tidak ditemukan.");
        }

        return DB::transaction(function () use ($sourceRules, $newVersion) {
            foreach ($sourceRules as $rule) {
                Rule::create([
                    'rule_code' => $rule->rule_code,
                    'version' => $newVersion,
                    'rule_type' => $rule->rule_type,
                    'priority' => $rule->priority,
                    'condition_json' => $rule->condition_json,
                    'conclusion_category' => $rule->conclusion_category,
                    'conclusion_detail' => $rule->conclusion_detail,
                    'is_active' => false,
                    'is_frozen' => false,
                    'frozen_at' => null,
                    'approved_by_expert_id' => null,
                    'expert_approval_notes' => null,
                    'expert_approved_at' => null,
                ]);
            }

            return Rule::query()->where('version', $newVersion)->orderBy('priority')->get();
        });
    }

    public function activateVersion(string $version): void
    {
        if (! Rule::where('version', $version)->exists()) {
            throw new RuntimeException("Versi aturan {$version} tidak ditemukan.");
        }

        DB::transaction(function () use ($version): void {
            // Query builder updates only is_active so already-frozen historical versions remain switchable.
            Rule::query()->update(['is_active' => false]);
            Rule::query()->where('version', $version)->update(['is_active' => true]);
        });
    }

    /**
     * Verify gate + 32-state category coverage before allowing freeze.
     *
     * @return list<string> Validation issues (empty if valid)
     */
    public function validateVersionCoverage(string $version): array
    {
        $rules = Rule::query()
            ->where('version', $version)
            ->orderBy('priority')
            ->get();

        if ($rules->isEmpty()) {
            return ["Versi {$version} tidak memiliki aturan."];
        }

        $issues = [];
        if (! $rules->contains(fn (Rule $r) => $r->rule_type === Rule::TYPE_GATE)) {
            $issues[] = "Versi {$version} belum memiliki aturan tipe gate (Completeness Gate).";
        }

        if (! $rules->contains(fn (Rule $r) => $r->rule_type === Rule::TYPE_CATEGORY)) {
            $issues[] = "Versi {$version} belum memiliki aturan tipe category.";
        }

        $indicators = Indicator::query()->where('is_active', true)->orderBy('code')->get();
        if ($indicators->count() === 5 && empty($issues)) {
            $indicatorPayload = $indicators->map(fn (Indicator $ind) => [
                'id' => $ind->id,
                'code' => $ind->code,
                'name' => $ind->name,
                'category' => $ind->category,
                'min_score' => $ind->min_score,
                'is_active' => true,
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

            $codes = $indicators->pluck('code')->values()->all();
            for ($mask = 0; $mask < 32; $mask++) {
                $evidences = [];
                foreach ($codes as $bit => $code) {
                    $passed = (($mask >> $bit) & 1) === 1;
                    $evidences[$code] = [
                        'status' => Evidence::STATUS_TERVERIFIKASI,
                        'score' => $passed ? 80 : 50,
                    ];
                }

                $res = $this->engine->evaluate($indicatorPayload, $evidences, $version, $rulePayload);
                if ($res['winning_rule_code'] === null) {
                    $issues[] = "Kombinasi status biner #{$mask} belum tercakup aturan kategori mana pun pada versi {$version}.";
                    break;
                }
            }
        }

        return $issues;
    }

    public function freezeVersion(string $version): void
    {
        $rules = Rule::query()->where('version', $version)->get();
        if ($rules->isEmpty()) {
            throw new RuntimeException("Versi aturan {$version} tidak ditemukan.");
        }

        if ($rules->every(fn (Rule $r) => $r->is_frozen)) {
            throw new FrozenRuleVersionException($version);
        }

        $issues = $this->validateVersionCoverage($version);
        if (! empty($issues)) {
            throw new InvalidArgumentException(implode(' ', $issues));
        }

        $now = now();
        DB::transaction(function () use ($rules, $now): void {
            foreach ($rules as $rule) {
                if ($rule->is_frozen) {
                    continue;
                }
                $rule->update([
                    'is_frozen' => true,
                    'frozen_at' => $now,
                ]);
            }
        });
    }

    public function approveVersionByExpert(string $version, int $expertId, ?string $notes = null): void
    {
        $rules = Rule::query()->where('version', $version)->get();
        if ($rules->isEmpty()) {
            throw new RuntimeException("Versi aturan {$version} tidak ditemukan.");
        }

        if ($rules->contains(fn (Rule $r) => $r->is_frozen)) {
            throw new FrozenRuleVersionException($version);
        }

        $now = now();
        DB::transaction(function () use ($rules, $expertId, $notes, $now): void {
            foreach ($rules as $rule) {
                $rule->update([
                    'approved_by_expert_id' => $expertId,
                    'expert_approval_notes' => $notes,
                    'expert_approved_at' => $now,
                ]);
            }
        });
    }

    /**
     * Dry-run rule simulation without persisting evaluations or traces.
     *
     * @param  array<string, array{status?: string, score?: int|null}>  $simulatedInputs
     * @return array<string, mixed>
     */
    public function simulateDryRun(string $version, array $simulatedInputs): array
    {
        $indicators = Indicator::query()->where('is_active', true)->orderBy('code')->get();
        $rules = Rule::query()->where('version', $version)->orderBy('priority')->get();

        if ($rules->isEmpty()) {
            throw new RuntimeException("Versi aturan {$version} tidak ditemukan.");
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

        return $this->engine->evaluate(
            $indicators->map(fn (Indicator $ind) => [
                'id' => $ind->id,
                'code' => $ind->code,
                'name' => $ind->name,
                'category' => $ind->category,
                'min_score' => $ind->min_score,
                'is_active' => $ind->is_active,
            ])->all(),
            $simulatedInputs,
            $version,
            $rules->map(fn (Rule $r) => [
                'id' => $r->id,
                'rule_code' => $r->rule_code,
                'version' => $r->version,
                'rule_type' => $r->rule_type,
                'priority' => $r->priority,
                'condition_json' => $r->condition_json,
                'conclusion_category' => $r->conclusion_category,
                'conclusion_detail' => $r->conclusion_detail,
            ])->all(),
            $recommendationsByCode
        );
    }
}
