<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\ExpertValidation;
use App\Models\SusResponse;
use App\Models\User;
use App\Services\RuleManagementService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(RuleManagementService $ruleManager): View
    {
        $activeVersion = $ruleManager->activeVersion();
        $versions = $ruleManager->versionsSummary();
        $activeMeta = collect($versions)->firstWhere('version', $activeVersion);

        $latestEvals = Evaluation::where('is_latest', true)->get();
        $categoryCounts = [
            Evaluation::CATEGORY_BELUM_DAPAT_DINILAI => $latestEvals->where('final_category', Evaluation::CATEGORY_BELUM_DAPAT_DINILAI)->count(),
            Evaluation::CATEGORY_SIAP_MAGANG => $latestEvals->where('final_category', Evaluation::CATEGORY_SIAP_MAGANG)->count(),
            Evaluation::CATEGORY_SIAP_BERSYARAT => $latestEvals->where('final_category', Evaluation::CATEGORY_SIAP_BERSYARAT)->count(),
            Evaluation::CATEGORY_BELUM_SIAP_MAGANG => $latestEvals->where('final_category', Evaluation::CATEGORY_BELUM_SIAP_MAGANG)->count(),
        ];

        $completedValidations = ExpertValidation::query()
            ->where('validation_status', ExpertValidation::STATUS_COMPLETED)
            ->with('evaluation')
            ->get();

        $totalValidated = $completedValidations->count();
        $agreements = $completedValidations->filter(
            fn (ExpertValidation $v) => $v->expert_category === $v->evaluation?->final_category
        )->count();

        $agreementRate = $totalValidated > 0 ? round(($agreements / $totalValidated) * 100, 2) : 0.0;

        $borderlineCount = $latestEvals->filter(function (Evaluation $eval): bool {
            foreach (($eval->evidence_snapshot_json ?? []) as $item) {
                $score = $item['score'] ?? null;
                $min = (int) ($item['min_score'] ?? 70);
                if ($score !== null && $score >= ($min - 3) && $score <= ($min - 1)) {
                    return true;
                }
            }

            return false;
        })->count();

        $susMean = SusResponse::count() > 0 ? round((float) SusResponse::avg('sus_score'), 2) : 0.0;

        return view('admin.dashboard', [
            'userCounts' => [
                'mahasiswa' => User::where('role', User::ROLE_MAHASISWA)->count(),
                'penilai' => User::where('role', User::ROLE_PENILAI)->count(),
                'pakar' => User::where('role', User::ROLE_PAKAR)->count(),
                'admin' => User::where('role', User::ROLE_ADMIN)->count(),
            ],
            'pendingEvidenceCount' => Evidence::where('status', Evidence::STATUS_BELUM_DIVERIFIKASI)->count(),
            'verifiedEvidenceCount' => Evidence::where('status', Evidence::STATUS_TERVERIFIKASI)->count(),
            'categoryCounts' => $categoryCounts,
            'activeVersion' => $activeVersion,
            'activeMeta' => $activeMeta,
            'totalValidated' => $totalValidated,
            'agreementRate' => $agreementRate,
            'borderlineCount' => $borderlineCount,
            'susMean' => $susMean,
            'susCount' => SusResponse::count(),
        ]);
    }
}
