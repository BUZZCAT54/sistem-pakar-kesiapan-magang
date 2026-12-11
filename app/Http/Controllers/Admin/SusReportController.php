<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SusResponse;
use App\Models\User;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SusReportController extends Controller
{
    public function index(): View
    {
        $responses = SusResponse::query()
            ->orderByDesc('created_at')
            ->get();

        $totalCount = $responses->count();
        $overallMean = $totalCount > 0 ? round((float) $responses->avg('sus_score'), 2) : 0.0;

        $mahasiswaResponses = $responses->where('respondent_role', User::ROLE_MAHASISWA);
        $penilaiResponses = $responses->where('respondent_role', User::ROLE_PENILAI);

        $mahasiswaMean = $mahasiswaResponses->count() > 0 ? round((float) $mahasiswaResponses->avg('sus_score'), 2) : 0.0;
        $penilaiMean = $penilaiResponses->count() > 0 ? round((float) $penilaiResponses->avg('sus_score'), 2) : 0.0;

        $ratingBadge = match (true) {
            $totalCount === 0 => 'Belum Ada Responden',
            $overallMean >= 80.0 => 'Unggul (>= 80.00)',
            $overallMean >= 68.0 => 'Memenuhi Target (>= 68.00)',
            default => 'Perlu Perbaikan (< 68.00)',
        };

        return view('admin.sus.index', [
            'responses' => $responses,
            'totalCount' => $totalCount,
            'overallMean' => $overallMean,
            'mahasiswaMean' => $mahasiswaMean,
            'mahasiswaCount' => $mahasiswaResponses->count(),
            'penilaiMean' => $penilaiMean,
            'penilaiCount' => $penilaiResponses->count(),
            'ratingBadge' => $ratingBadge,
        ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $responses = SusResponse::query()->orderBy('id')->get();

        return response()->streamDownload(function () use ($responses): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'respondent_id', 'respondent_role',
                'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10',
                'sus_score', 'notes', 'created_at',
            ]);

            foreach ($responses as $r) {
                $notes = (string) ($r->notes ?? '');
                if ($notes !== '' && in_array($notes[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    $notes = "'".$notes;
                }

                fputcsv($out, [
                    "SUS-{$r->id}",
                    $r->respondent_role,
                    $r->q1, $r->q2, $r->q3, $r->q4, $r->q5,
                    $r->q6, $r->q7, $r->q8, $r->q9, $r->q10,
                    number_format((float) $r->sus_score, 2, '.', ''),
                    $notes,
                    $r->created_at?->toIso8601String() ?? '',
                ]);
            }

            fclose($out);
        }, 'laporan_sus_sistem_pakar.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
