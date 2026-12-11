<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpertValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function validationCsv(): StreamedResponse
    {
        $validations = ExpertValidation::query()
            ->where('validation_status', ExpertValidation::STATUS_COMPLETED)
            ->with(['evaluation.traces.rule'])
            ->orderBy('evaluation_id')
            ->orderBy('expert_id')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="validasi_pakar_sistem_pakar.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return response()->streamDownload(function () use ($validations): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'case_id',
                'rule_version',
                'expert_code',
                'k1_score',
                'k2_score',
                'k3_score',
                'k4_score',
                'k5_score',
                'is_borderline_67_69',
                'system_category',
                'fired_rule_codes',
                'expert_category',
                'is_agreement',
                'discrepancy_notes',
            ]);

            foreach ($validations as $val) {
                $eval = $val->evaluation;
                if (! $eval) {
                    continue;
                }

                $snapshot = $eval->evidence_snapshot_json ?? [];
                $scores = [];
                $isBorderline = false;

                foreach (['K1', 'K2', 'K3', 'K4', 'K5'] as $code) {
                    $entry = $snapshot[$code] ?? [];
                    $score = isset($entry['score']) ? (int) $entry['score'] : null;
                    $min = (int) ($entry['min_score'] ?? 70);
                    $scores[$code] = $score !== null ? (string) $score : '';

                    if ($score !== null && $score >= ($min - 3) && $score <= ($min - 1)) {
                        $isBorderline = true;
                    }
                }

                $firedRuleCodes = $eval->traces
                    ->map(fn ($t) => $t->rule?->rule_code)
                    ->filter()
                    ->implode('; ');

                $isAgreement = $val->expert_category === $eval->final_category ? '1' : '0';

                fputcsv($out, [
                    $this->escapeCsvFormula((string) $eval->case_id),
                    $this->escapeCsvFormula((string) $eval->rule_version),
                    $this->escapeCsvFormula("EXP-{$val->expert_id}"),
                    $scores['K1'],
                    $scores['K2'],
                    $scores['K3'],
                    $scores['K4'],
                    $scores['K5'],
                    $isBorderline ? '1' : '0',
                    $this->escapeCsvFormula((string) $eval->final_category),
                    $this->escapeCsvFormula($firedRuleCodes),
                    $this->escapeCsvFormula((string) $val->expert_category),
                    $isAgreement,
                    $this->escapeCsvFormula((string) ($val->discrepancy_notes ?? '')),
                ]);
            }

            fclose($out);
        }, 'validasi_pakar_sistem_pakar.csv', $headers);
    }

    private function escapeCsvFormula(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
