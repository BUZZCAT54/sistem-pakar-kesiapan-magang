<?php

namespace App\Http\Controllers\Penilai;

use App\Http\Controllers\Controller;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $pendingEvidences = Evidence::query()
            ->where('status', Evidence::STATUS_BELUM_DIVERIFIKASI)
            ->with(['student', 'indicator'])
            ->orderBy('updated_at')
            ->get();

        $verifiedEvidences = Evidence::query()
            ->where('status', Evidence::STATUS_TERVERIFIKASI)
            ->with(['student', 'indicator', 'verifier'])
            ->orderByDesc('verified_at')
            ->limit(25)
            ->get();

        $students = User::query()
            ->where('role', User::ROLE_MAHASISWA)
            ->with([
                'evidences.indicator',
                'evaluations' => fn ($q) => $q->where('is_latest', true),
            ])
            ->orderBy('name')
            ->get();

        $indicators = Indicator::query()->where('is_active', true)->orderBy('code')->get();

        return view('penilai.dashboard', [
            'pendingEvidences' => $pendingEvidences,
            'verifiedEvidences' => $verifiedEvidences,
            'students' => $students,
            'indicators' => $indicators,
        ]);
    }
}
