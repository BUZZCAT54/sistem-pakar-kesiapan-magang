<?php

namespace Tests\Unit;

use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Rule;
use App\Services\ForwardChainingService;
use App\Services\SusScoringService;
use PHPUnit\Framework\TestCase;

class ForwardChainingServiceTest extends TestCase
{
    private ForwardChainingService $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new ForwardChainingService;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function defaultIndicators(int $minScore = 70): array
    {
        return [
            ['id' => 1, 'code' => 'K1', 'name' => 'Analisis Kebutuhan Sistem', 'category' => Indicator::CATEGORY_TEKNIS, 'min_score' => $minScore, 'is_active' => true],
            ['id' => 2, 'code' => 'K2', 'name' => 'Perancangan & Basis Data', 'category' => Indicator::CATEGORY_TEKNIS, 'min_score' => $minScore, 'is_active' => true],
            ['id' => 3, 'code' => 'K3', 'name' => 'Pemrograman Web', 'category' => Indicator::CATEGORY_TEKNIS, 'min_score' => $minScore, 'is_active' => true],
            ['id' => 4, 'code' => 'K4', 'name' => 'Komunikasi Teknis', 'category' => Indicator::CATEGORY_NONTEKNIS, 'min_score' => $minScore, 'is_active' => true],
            ['id' => 5, 'code' => 'K5', 'name' => 'Kerja Sama Tim', 'category' => Indicator::CATEGORY_NONTEKNIS, 'min_score' => $minScore, 'is_active' => true],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function defaultRules(): array
    {
        return [
            [
                'id' => 1,
                'rule_code' => 'R1',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_GATE,
                'priority' => 1,
                'condition_json' => ['any_status_in' => [Evidence::STATUS_BELUM_TERSEDIA, Evidence::STATUS_BELUM_DIVERIFIKASI]],
                'conclusion_category' => Evaluation::CATEGORY_BELUM_DAPAT_DINILAI,
                'conclusion_detail' => 'Completeness Gate: bukti belum lengkap atau belum diverifikasi',
            ],
            [
                'id' => 2,
                'rule_code' => 'R2',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 2,
                'condition_json' => ['all_verified' => true, 'teknis_failed' => ['op' => 'eq', 'value' => 0], 'nonteknis_failed' => ['op' => 'eq', 'value' => 0]],
                'conclusion_category' => Evaluation::CATEGORY_SIAP_MAGANG,
                'conclusion_detail' => 'Seluruh kompetensi teknis dan nonteknis terpenuhi (>= 70)',
            ],
            [
                'id' => 3,
                'rule_code' => 'R3',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 3,
                'condition_json' => ['all_verified' => true, 'teknis_failed' => ['op' => 'eq', 'value' => 1], 'nonteknis_failed' => ['op' => 'eq', 'value' => 0]],
                'conclusion_category' => Evaluation::CATEGORY_SIAP_BERSYARAT,
                'conclusion_detail' => 'Perbaikan 1 indikator teknis',
            ],
            [
                'id' => 4,
                'rule_code' => 'R4',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 4,
                'condition_json' => ['all_verified' => true, 'teknis_failed' => ['op' => 'eq', 'value' => 0], 'nonteknis_failed' => ['op' => 'gte', 'value' => 1]],
                'conclusion_category' => Evaluation::CATEGORY_SIAP_BERSYARAT,
                'conclusion_detail' => 'Penguatan nonteknis',
            ],
            [
                'id' => 5,
                'rule_code' => 'R5',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 5,
                'condition_json' => ['all_verified' => true, 'teknis_failed' => ['op' => 'gte', 'value' => 2], 'nonteknis_failed' => ['op' => 'eq', 'value' => 0]],
                'conclusion_category' => Evaluation::CATEGORY_BELUM_SIAP_MAGANG,
                'conclusion_detail' => 'Pembekalan teknis intensif',
            ],
            [
                'id' => 6,
                'rule_code' => 'R6',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 6,
                'condition_json' => ['all_verified' => true, 'teknis_failed' => ['op' => 'gte', 'value' => 1], 'nonteknis_failed' => ['op' => 'gte', 'value' => 1]],
                'conclusion_category' => Evaluation::CATEGORY_BELUM_SIAP_MAGANG,
                'conclusion_detail' => 'Pembekalan terpadu',
            ],
            ['id' => 7, 'rule_code' => 'R7_K1', 'version' => 'v1.0', 'rule_type' => Rule::TYPE_RECOMMENDATION, 'priority' => 7, 'condition_json' => ['all_verified' => true, 'indicator_code' => 'K1', 'score_lt_min' => true], 'conclusion_category' => 'Rekomendasi Perbaikan', 'conclusion_detail' => 'Perbaikan K1'],
            ['id' => 8, 'rule_code' => 'R7_K2', 'version' => 'v1.0', 'rule_type' => Rule::TYPE_RECOMMENDATION, 'priority' => 8, 'condition_json' => ['all_verified' => true, 'indicator_code' => 'K2', 'score_lt_min' => true], 'conclusion_category' => 'Rekomendasi Perbaikan', 'conclusion_detail' => 'Perbaikan K2'],
            ['id' => 9, 'rule_code' => 'R7_K3', 'version' => 'v1.0', 'rule_type' => Rule::TYPE_RECOMMENDATION, 'priority' => 9, 'condition_json' => ['all_verified' => true, 'indicator_code' => 'K3', 'score_lt_min' => true], 'conclusion_category' => 'Rekomendasi Perbaikan', 'conclusion_detail' => 'Perbaikan K3'],
            ['id' => 10, 'rule_code' => 'R7_K4', 'version' => 'v1.0', 'rule_type' => Rule::TYPE_RECOMMENDATION, 'priority' => 10, 'condition_json' => ['all_verified' => true, 'indicator_code' => 'K4', 'score_lt_min' => true], 'conclusion_category' => 'Rekomendasi Perbaikan', 'conclusion_detail' => 'Perbaikan K4'],
            ['id' => 11, 'rule_code' => 'R7_K5', 'version' => 'v1.0', 'rule_type' => Rule::TYPE_RECOMMENDATION, 'priority' => 11, 'condition_json' => ['all_verified' => true, 'indicator_code' => 'K5', 'score_lt_min' => true], 'conclusion_category' => 'Rekomendasi Perbaikan', 'conclusion_detail' => 'Perbaikan K5'],
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function defaultRecommendations(): array
    {
        $recs = [];
        foreach (['K1', 'K2', 'K3', 'K4', 'K5'] as $idx => $code) {
            $recs[$code] = [[
                'id' => $idx + 1,
                'indicator_code' => $code,
                'title' => "Latihan {$code}",
                'action_steps' => "Langkah perbaikan {$code}",
            ]];
        }

        return $recs;
    }

    public function test_completeness_gate_halts_score_inference_when_any_indicator_unverified(): void
    {
        $evidences = [
            'K1' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 95],
            'K2' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 90],
            'K3' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 88],
            'K4' => ['status' => Evidence::STATUS_BELUM_DIVERIFIKASI, 'score' => null],
            'K5' => ['status' => Evidence::STATUS_BELUM_TERSEDIA, 'score' => null],
        ];

        $result = $this->engine->evaluate(
            $this->defaultIndicators(),
            $evidences,
            'v1.0',
            $this->defaultRules(),
            $this->defaultRecommendations()
        );

        $this->assertSame(Evaluation::CATEGORY_BELUM_DAPAT_DINILAI, $result['final_category']);
        $this->assertCount(1, $result['traces']);
        $this->assertSame('R1', $result['traces'][0]['rule_code']);
        $this->assertSame(['K4', 'K5'], $result['incomplete_indicators']);
        $this->assertSame([], $result['recommendations']);
    }

    public function test_exhaustive_32_state_mece_matrix_and_r7_recommendations(): void
    {
        $codes = ['K1', 'K2', 'K3', 'K4', 'K5'];
        $indicators = $this->defaultIndicators();
        $rules = $this->defaultRules();
        $recs = $this->defaultRecommendations();

        for ($mask = 0; $mask < 32; $mask++) {
            $evidences = [];
            $teknisFail = 0;
            $nonteknisFail = 0;
            $failedCodes = [];

            foreach ($codes as $bit => $code) {
                $passed = (($mask >> $bit) & 1) === 1;
                $evidences[$code] = [
                    'status' => Evidence::STATUS_TERVERIFIKASI,
                    'score' => $passed ? 70 : 69,
                ];
                if (! $passed) {
                    $failedCodes[] = $code;
                    if (in_array($code, ['K1', 'K2', 'K3'], true)) {
                        $teknisFail++;
                    } else {
                        $nonteknisFail++;
                    }
                }
            }

            $result = $this->engine->evaluate($indicators, $evidences, 'v1.0', $rules, $recs);

            if ($teknisFail === 0 && $nonteknisFail === 0) {
                $expectedRule = 'R2';
                $expectedCategory = Evaluation::CATEGORY_SIAP_MAGANG;
            } elseif ($teknisFail === 1 && $nonteknisFail === 0) {
                $expectedRule = 'R3';
                $expectedCategory = Evaluation::CATEGORY_SIAP_BERSYARAT;
            } elseif ($teknisFail === 0 && $nonteknisFail >= 1) {
                $expectedRule = 'R4';
                $expectedCategory = Evaluation::CATEGORY_SIAP_BERSYARAT;
            } elseif ($teknisFail >= 2 && $nonteknisFail === 0) {
                $expectedRule = 'R5';
                $expectedCategory = Evaluation::CATEGORY_BELUM_SIAP_MAGANG;
            } else {
                $expectedRule = 'R6';
                $expectedCategory = Evaluation::CATEGORY_BELUM_SIAP_MAGANG;
            }

            $this->assertSame($expectedCategory, $result['final_category'], "Mask {$mask}");
            $this->assertSame($expectedRule, $result['winning_rule_code'], "Mask {$mask}");

            $expectedTraceCodes = array_merge([$expectedRule], array_map(fn (string $c) => "R7_{$c}", $failedCodes));
            $actualTraceCodes = array_column($result['traces'], 'rule_code');
            $this->assertSame($expectedTraceCodes, $actualTraceCodes, "Mask {$mask}");
            $this->assertCount(count($failedCodes), $result['recommendations'], "Mask {$mask}");
        }
    }

    public function test_non_compensatory_high_scores_cannot_mask_single_borderline_deficit(): void
    {
        $evidences = [
            'K1' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 100],
            'K2' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 100],
            'K3' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 100],
            'K4' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 100],
            'K5' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 69],
        ];

        $result = $this->engine->evaluate(
            $this->defaultIndicators(),
            $evidences,
            'v1.0',
            $this->defaultRules(),
            $this->defaultRecommendations()
        );

        $this->assertSame(Evaluation::CATEGORY_SIAP_BERSYARAT, $result['final_category']);
        $this->assertSame('R4', $result['winning_rule_code']);
        $this->assertSame('Penguatan nonteknis', $result['final_detail']);
    }

    public function test_sus_scoring_service_computes_brooke_formula_accurately(): void
    {
        $sus = new SusScoringService;

        $this->assertSame(100.0, $sus->calculate([5, 1, 5, 1, 5, 1, 5, 1, 5, 1]));
        $this->assertSame(0.0, $sus->calculate([1, 5, 1, 5, 1, 5, 1, 5, 1, 5]));
        $this->assertSame(75.0, $sus->calculate([4, 2, 4, 2, 4, 2, 4, 2, 4, 2]));
        $this->assertSame(50.0, $sus->calculate([3, 3, 3, 3, 3, 3, 3, 3, 3, 3]));
    }
}
