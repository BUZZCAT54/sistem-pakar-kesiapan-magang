<?php

namespace Database\Seeders;

use App\Models\Evaluation;
use App\Models\Rule;
use Illuminate\Database\Seeder;

class RuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'rule_code' => 'R1',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_GATE,
                'priority' => 1,
                'condition_json' => [
                    'any_status_in' => ['belum_tersedia', 'belum_diverifikasi'],
                ],
                'conclusion_category' => Evaluation::CATEGORY_BELUM_DAPAT_DINILAI,
                'conclusion_detail' => 'Completeness Gate: bukti belum lengkap atau belum diverifikasi',
            ],
            [
                'rule_code' => 'R2',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 2,
                'condition_json' => [
                    'all_verified' => true,
                    'teknis_failed' => ['op' => 'eq', 'value' => 0],
                    'nonteknis_failed' => ['op' => 'eq', 'value' => 0],
                ],
                'conclusion_category' => Evaluation::CATEGORY_SIAP_MAGANG,
                'conclusion_detail' => 'Seluruh kompetensi teknis dan nonteknis terpenuhi (>= 70)',
            ],
            [
                'rule_code' => 'R3',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 3,
                'condition_json' => [
                    'all_verified' => true,
                    'teknis_failed' => ['op' => 'eq', 'value' => 1],
                    'nonteknis_failed' => ['op' => 'eq', 'value' => 0],
                ],
                'conclusion_category' => Evaluation::CATEGORY_SIAP_BERSYARAT,
                'conclusion_detail' => 'Perbaikan 1 indikator teknis',
            ],
            [
                'rule_code' => 'R4',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 4,
                'condition_json' => [
                    'all_verified' => true,
                    'teknis_failed' => ['op' => 'eq', 'value' => 0],
                    'nonteknis_failed' => ['op' => 'gte', 'value' => 1],
                ],
                'conclusion_category' => Evaluation::CATEGORY_SIAP_BERSYARAT,
                'conclusion_detail' => 'Penguatan nonteknis',
            ],
            [
                'rule_code' => 'R5',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 5,
                'condition_json' => [
                    'all_verified' => true,
                    'teknis_failed' => ['op' => 'gte', 'value' => 2],
                    'nonteknis_failed' => ['op' => 'eq', 'value' => 0],
                ],
                'conclusion_category' => Evaluation::CATEGORY_BELUM_SIAP_MAGANG,
                'conclusion_detail' => 'Pembekalan teknis intensif',
            ],
            [
                'rule_code' => 'R6',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_CATEGORY,
                'priority' => 6,
                'condition_json' => [
                    'all_verified' => true,
                    'teknis_failed' => ['op' => 'gte', 'value' => 1],
                    'nonteknis_failed' => ['op' => 'gte', 'value' => 1],
                ],
                'conclusion_category' => Evaluation::CATEGORY_BELUM_SIAP_MAGANG,
                'conclusion_detail' => 'Pembekalan terpadu',
            ],
            [
                'rule_code' => 'R7_K1',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_RECOMMENDATION,
                'priority' => 7,
                'condition_json' => [
                    'all_verified' => true,
                    'indicator_code' => 'K1',
                    'score_lt_min' => true,
                ],
                'conclusion_category' => 'Rekomendasi Perbaikan',
                'conclusion_detail' => 'Tambahkan latihan penguatan K1 (Analisis Kebutuhan Sistem)',
            ],
            [
                'rule_code' => 'R7_K2',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_RECOMMENDATION,
                'priority' => 8,
                'condition_json' => [
                    'all_verified' => true,
                    'indicator_code' => 'K2',
                    'score_lt_min' => true,
                ],
                'conclusion_category' => 'Rekomendasi Perbaikan',
                'conclusion_detail' => 'Tambahkan latihan penguatan K2 (Perancangan & Basis Data)',
            ],
            [
                'rule_code' => 'R7_K3',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_RECOMMENDATION,
                'priority' => 9,
                'condition_json' => [
                    'all_verified' => true,
                    'indicator_code' => 'K3',
                    'score_lt_min' => true,
                ],
                'conclusion_category' => 'Rekomendasi Perbaikan',
                'conclusion_detail' => 'Tambahkan latihan penguatan K3 (Pemrograman Web)',
            ],
            [
                'rule_code' => 'R7_K4',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_RECOMMENDATION,
                'priority' => 10,
                'condition_json' => [
                    'all_verified' => true,
                    'indicator_code' => 'K4',
                    'score_lt_min' => true,
                ],
                'conclusion_category' => 'Rekomendasi Perbaikan',
                'conclusion_detail' => 'Tambahkan latihan penguatan K4 (Komunikasi Teknis)',
            ],
            [
                'rule_code' => 'R7_K5',
                'version' => 'v1.0',
                'rule_type' => Rule::TYPE_RECOMMENDATION,
                'priority' => 11,
                'condition_json' => [
                    'all_verified' => true,
                    'indicator_code' => 'K5',
                    'score_lt_min' => true,
                ],
                'conclusion_category' => 'Rekomendasi Perbaikan',
                'conclusion_detail' => 'Tambahkan latihan penguatan K5 (Kerja Sama Tim)',
            ],
        ];

        foreach ($rules as $rule) {
            $existing = Rule::where('version', $rule['version'])
                ->where('rule_code', $rule['rule_code'])
                ->first();

            if ($existing && $existing->is_frozen) {
                continue;
            }

            Rule::updateOrCreate(
                ['version' => $rule['version'], 'rule_code' => $rule['rule_code']],
                array_merge($rule, ['is_active' => true, 'is_frozen' => false])
            );
        }
    }
}
