<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSusRequest;
use App\Models\SusResponse;
use App\Services\SusScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusController extends Controller
{
    /**
     * Standard Brooke (1996) 10-item SUS statements in Indonesian.
     *
     * @return list<string>
     */
    public static function questions(): array
    {
        return [
            1 => 'Saya rasa saya akan sering menggunakan sistem pakar evaluasi kesiapan magang ini.',
            2 => 'Saya merasa sistem ini terlalu rumit tanpa alasan yang jelas.',
            3 => 'Saya merasa sistem ini mudah untuk digunakan.',
            4 => 'Saya rasa saya membutuhkan bantuan teknis agar dapat menggunakan sistem ini.',
            5 => 'Saya merasa berbagai fitur dalam sistem ini terintegrasi dengan baik.',
            6 => 'Saya merasa terlalu banyak ketidakkonsistenan dalam sistem ini.',
            7 => 'Saya membayangkan kebanyakan mahasiswa/penilai akan cepat belajar menggunakan sistem ini.',
            8 => 'Saya merasa sistem ini sangat merepotkan untuk digunakan.',
            9 => 'Saya merasa sangat percaya diri menggunakan sistem ini.',
            10 => 'Saya harus mempelajari banyak hal terlebih dahulu sebelum dapat menggunakan sistem ini.',
        ];
    }

    public function index(Request $request): View
    {
        $existing = SusResponse::where('user_id', $request->user()->id)->first();

        return view('sus.index', [
            'questions' => self::questions(),
            'existing' => $existing,
        ]);
    }

    public function store(StoreSusRequest $request, SusScoringService $susScoring): RedirectResponse
    {
        $user = $request->user();

        if (SusResponse::where('user_id', $user->id)->exists()) {
            return redirect()
                ->route('sus.index')
                ->withErrors(['sus' => 'Anda sudah mengisi kuesioner SUS untuk sesi ini.']);
        }

        $answers = [];
        $payload = [
            'user_id' => $user->id,
            'respondent_role' => $user->role,
            'notes' => $request->validated('notes'),
        ];

        for ($i = 1; $i <= 10; $i++) {
            $val = (int) $request->validated("q{$i}");
            $answers[] = $val;
            $payload["q{$i}"] = $val;
        }

        $payload['sus_score'] = $susScoring->calculate($answers);
        SusResponse::create($payload);

        return redirect()
            ->route('sus.index')
            ->with('sakuga_done', 'submit-sus')
            ->with('sakuga_toast', "Terima kasih! Skor SUS Anda tercatat sebesar {$payload['sus_score']}.");
    }
}
