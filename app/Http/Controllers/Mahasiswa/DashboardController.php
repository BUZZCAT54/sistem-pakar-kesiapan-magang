<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Indicator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user();
        $indicators = Indicator::query()->where('is_active', true)->orderBy('code')->get();
        $evidences = Evidence::query()
            ->where('user_id', $student->id)
            ->get()
            ->keyBy('indicator_id');

        $totalIndicators = $indicators->count();
        $verifiedCount = 0;
        $submittedCount = 0;

        foreach ($indicators as $indicator) {
            $ev = $evidences->get($indicator->id);
            if ($ev && $ev->status === Evidence::STATUS_TERVERIFIKASI) {
                $verifiedCount++;
                $submittedCount++;
            } elseif ($ev && $ev->status === Evidence::STATUS_BELUM_DIVERIFIKASI) {
                $submittedCount++;
            }
        }

        $latestEvaluation = Evaluation::query()
            ->where('user_id', $student->id)
            ->where('is_latest', true)
            ->with('traces.rule')
            ->first();

        return view('mahasiswa.dashboard', [
            'student' => $student,
            'indicators' => $indicators,
            'evidences' => $evidences,
            'totalIndicators' => $totalIndicators,
            'verifiedCount' => $verifiedCount,
            'submittedCount' => $submittedCount,
            'progressPercent' => $totalIndicators > 0 ? (int) round(($verifiedCount / $totalIndicators) * 100) : 0,
            'latestEvaluation' => $latestEvaluation,
        ]);
    }
}
