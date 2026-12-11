<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Pure-PHP non-compensatory Forward Chaining inference engine.
 * Zero framework HTTP, Auth, Session, View, or DB dependencies.
 */
class ForwardChainingService
{
    /**
     * @param  iterable<int, array<string, mixed>>  $indicators
     * @param  array<string, array<string, mixed>>  $evidencesByCode
     * @param  iterable<int, array<string, mixed>>  $rules
     * @param  array<string, list<array<string, mixed>>>  $recommendationsByCode
     * @return array<string, mixed>
     */
    public function evaluate(
        iterable $indicators,
        array $evidencesByCode,
        string $ruleVersion,
        iterable $rules,
        array $recommendationsByCode = []
    ): array {
        $facts = $this->buildFacts($indicators, $evidencesByCode);
        $summary = $this->summarizeFacts($facts);

        $sortedRules = $this->sortRules($rules);

        // Stage 1: Completeness Gate (R1) halts score inference & R7 when any active indicator is unverified.
        foreach ($sortedRules as $rule) {
            if (($rule['rule_type'] ?? '') !== 'gate') {
                continue;
            }

            if ($this->matchesGate($rule['condition_json'] ?? [], $summary)) {
                return [
                    'rule_version' => $ruleVersion,
                    'final_category' => (string) $rule['conclusion_category'],
                    'final_detail' => $rule['conclusion_detail'] ?? null,
                    'winning_rule_id' => $rule['id'] ?? null,
                    'winning_rule_code' => (string) $rule['rule_code'],
                    'incomplete_indicators' => $summary['incomplete_codes'],
                    'facts' => $facts,
                    'traces' => [[
                        'rule_id' => $rule['id'] ?? null,
                        'rule_code' => (string) $rule['rule_code'],
                        'rule_type' => 'gate',
                        'matched_facts' => [
                            'gate_triggered' => true,
                            'incomplete_indicators' => $summary['incomplete_codes'],
                            'statuses' => $summary['statuses_by_code'],
                        ],
                    ]],
                    'recommendations' => [],
                ];
            }
        }

        // Stage 2: Mutually exclusive non-compensatory category rules ordered by priority ASC.
        $winningRule = null;
        $traces = [];

        foreach ($sortedRules as $rule) {
            if (($rule['rule_type'] ?? '') !== 'category') {
                continue;
            }

            if ($this->matchesCategory($rule['condition_json'] ?? [], $summary)) {
                $winningRule = $rule;
                $traces[] = [
                    'rule_id' => $rule['id'] ?? null,
                    'rule_code' => (string) $rule['rule_code'],
                    'rule_type' => 'category',
                    'matched_facts' => [
                        'all_verified' => $summary['all_verified'],
                        'teknis_failed_count' => $summary['teknis_failed'],
                        'nonteknis_failed_count' => $summary['nonteknis_failed'],
                        'failed_indicators' => $summary['failed_codes'],
                        'scores' => $summary['scores_by_code'],
                    ],
                ];
                break;
            }
        }

        // Stage 3: Multi-fire recommendation rules (R7_K1..K5) for each indicator below min_score.
        $recommendations = [];
        foreach ($sortedRules as $rule) {
            if (($rule['rule_type'] ?? '') !== 'recommendation') {
                continue;
            }

            $matchedCode = $this->matchesRecommendation($rule['condition_json'] ?? [], $facts, $summary);
            if ($matchedCode === null) {
                continue;
            }

            $traces[] = [
                'rule_id' => $rule['id'] ?? null,
                'rule_code' => (string) $rule['rule_code'],
                'rule_type' => 'recommendation',
                'matched_facts' => [
                    'indicator_code' => $matchedCode,
                    'score' => $facts[$matchedCode]['score'],
                    'min_score' => $facts[$matchedCode]['min_score'],
                    'passed' => false,
                ],
            ];

            foreach ($recommendationsByCode[$matchedCode] ?? [] as $rec) {
                $recommendations[] = $rec;
            }
        }

        return [
            'rule_version' => $ruleVersion,
            'final_category' => $winningRule ? (string) $winningRule['conclusion_category'] : 'Belum Dapat Dinilai',
            'final_detail' => $winningRule['conclusion_detail'] ?? 'Tidak ada aturan kategori yang cocok pada versi aturan aktif',
            'winning_rule_id' => $winningRule['id'] ?? null,
            'winning_rule_code' => $winningRule ? (string) $winningRule['rule_code'] : null,
            'incomplete_indicators' => [],
            'facts' => $facts,
            'traces' => $traces,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $indicators
     * @param  array<string, array<string, mixed>>  $evidencesByCode
     * @return array<string, array<string, mixed>>
     */
    private function buildFacts(iterable $indicators, array $evidencesByCode): array
    {
        $facts = [];
        foreach ($indicators as $indicator) {
            if (! ($indicator['is_active'] ?? true)) {
                continue;
            }

            $code = (string) $indicator['code'];
            $minScore = (int) ($indicator['min_score'] ?? 70);
            $ev = $evidencesByCode[$code] ?? [];
            $status = (string) ($ev['status'] ?? 'belum_tersedia');
            $score = isset($ev['score']) ? (int) $ev['score'] : null;
            $passed = ($status === 'terverifikasi' && $score !== null && $score >= $minScore);

            $facts[$code] = [
                'code' => $code,
                'name' => (string) ($indicator['name'] ?? $code),
                'category' => (string) ($indicator['category'] ?? 'teknis'),
                'min_score' => $minScore,
                'status' => $status,
                'score' => $status === 'terverifikasi' ? $score : null,
                'passed' => $passed,
            ];
        }

        return $facts;
    }

    /**
     * @param  array<string, array<string, mixed>>  $facts
     * @return array<string, mixed>
     */
    private function summarizeFacts(array $facts): array
    {
        $incompleteCodes = [];
        $failedCodes = [];
        $teknisFailed = 0;
        $nonteknisFailed = 0;
        $statusesByCode = [];
        $scoresByCode = [];

        foreach ($facts as $code => $fact) {
            $statusesByCode[$code] = $fact['status'];
            $scoresByCode[$code] = $fact['score'];

            if ($fact['status'] !== 'terverifikasi' || $fact['score'] === null) {
                $incompleteCodes[] = $code;

                continue;
            }

            if (! $fact['passed']) {
                $failedCodes[] = $code;
                if ($fact['category'] === 'teknis') {
                    $teknisFailed++;
                } else {
                    $nonteknisFailed++;
                }
            }
        }

        return [
            'all_verified' => count($facts) > 0 && count($incompleteCodes) === 0,
            'incomplete_codes' => $incompleteCodes,
            'failed_codes' => $failedCodes,
            'teknis_failed' => $teknisFailed,
            'nonteknis_failed' => $nonteknisFailed,
            'statuses_by_code' => $statusesByCode,
            'scores_by_code' => $scoresByCode,
        ];
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $rules
     * @return list<array<string, mixed>>
     */
    private function sortRules(iterable $rules): array
    {
        $list = [];
        foreach ($rules as $rule) {
            $list[] = $rule;
        }

        usort($list, function (array $a, array $b): int {
            $prioCmp = ((int) ($a['priority'] ?? 0)) <=> ((int) ($b['priority'] ?? 0));
            if ($prioCmp !== 0) {
                return $prioCmp;
            }

            return strcmp((string) ($a['rule_code'] ?? ''), (string) ($b['rule_code'] ?? ''));
        });

        return $list;
    }

    /**
     * @param  array<string, mixed>  $condition
     * @param  array<string, mixed>  $summary
     */
    private function matchesGate(array $condition, array $summary): bool
    {
        $blockedStatuses = $condition['any_status_in'] ?? ['belum_tersedia', 'belum_diverifikasi'];
        foreach ($summary['statuses_by_code'] as $status) {
            if (in_array($status, $blockedStatuses, true)) {
                return true;
            }
        }

        return ! $summary['all_verified'];
    }

    /**
     * @param  array<string, mixed>  $condition
     * @param  array<string, mixed>  $summary
     */
    private function matchesCategory(array $condition, array $summary): bool
    {
        if (($condition['all_verified'] ?? true) && ! $summary['all_verified']) {
            return false;
        }

        if (isset($condition['teknis_failed']) && ! $this->compareNumeric($summary['teknis_failed'], $condition['teknis_failed'])) {
            return false;
        }

        if (isset($condition['nonteknis_failed']) && ! $this->compareNumeric($summary['nonteknis_failed'], $condition['nonteknis_failed'])) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $condition
     * @param  array<string, array<string, mixed>>  $facts
     * @param  array<string, mixed>  $summary
     */
    private function matchesRecommendation(array $condition, array $facts, array $summary): ?string
    {
        if (($condition['all_verified'] ?? true) && ! $summary['all_verified']) {
            return null;
        }

        $code = $condition['indicator_code'] ?? null;
        if (! $code || ! isset($facts[$code])) {
            return null;
        }

        $fact = $facts[$code];
        if (($condition['score_lt_min'] ?? true) && $fact['status'] === 'terverifikasi' && ! $fact['passed']) {
            return (string) $code;
        }

        return null;
    }

    /**
     * @param  array{op?: string, value?: int|float}  $predicate
     */
    private function compareNumeric(int $actual, array $predicate): bool
    {
        $op = (string) ($predicate['op'] ?? 'eq');
        $target = (int) ($predicate['value'] ?? 0);

        return match ($op) {
            'eq' => $actual === $target,
            'gte' => $actual >= $target,
            'lte' => $actual <= $target,
            default => throw new InvalidArgumentException("Operator predikat aturan tidak dikenal: {$op}"),
        };
    }
}
