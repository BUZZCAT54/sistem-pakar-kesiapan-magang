<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaAndPenilaiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_evidences');
        Storage::fake('evaluation_snapshots');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_mahasiswa_upload_validation_rejects_illegal_mime_size_or_empty_submission(): void
    {
        $student = User::where('role', User::ROLE_MAHASISWA)->firstOrFail();
        $k1 = Indicator::where('code', 'K1')->firstOrFail();

        // Empty submission (neither file nor url)
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$k1->id}", ['student_notes' => 'kosong'])
            ->assertSessionHasErrors('file');

        // Illegal MIME / PHP payload
        $badFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1; ?>');
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$k1->id}", ['file' => $badFile])
            ->assertSessionHasErrors('file');

        // Oversized (> 10MB)
        $hugeFile = UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf');
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$k1->id}", ['file' => $hugeFile])
            ->assertSessionHasErrors('file');

        // Dangerous URL scheme
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$k1->id}", ['file_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('file_url');
    }

    public function test_completeness_gate_and_full_verification_to_siap_magang_and_siap_bersyarat(): void
    {
        $student = User::where('role', User::ROLE_MAHASISWA)->firstOrFail();
        $penilai = User::where('role', User::ROLE_PENILAI)->firstOrFail();
        $indicators = Indicator::orderBy('code')->get()->keyBy('code');

        // Student uploads K1 (PDF) and K3 (URL); K2, K4, K5 remain belum_tersedia -> Gate R1
        $pdf = UploadedFile::fake()->createWithContent('srs.pdf', '%PDF-1.4 SRS Content');
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$indicators['K1']->id}", [
                'file' => $pdf,
                'student_notes' => 'Dokumen SRS v1',
            ])
            ->assertRedirect('/mahasiswa/dashboard');

        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$indicators['K3']->id}", [
                'file_url' => 'https://github.com/ariq/web-crud-app',
            ])
            ->assertRedirect('/mahasiswa/dashboard');

        $evalGate = Evaluation::where('user_id', $student->id)->where('is_latest', true)->firstOrFail();
        $this->assertSame(Evaluation::CATEGORY_BELUM_DAPAT_DINILAI, $evalGate->final_category);

        // Upload remaining K2, K4, K5
        foreach (['K2', 'K4', 'K5'] as $code) {
            $file = UploadedFile::fake()->createWithContent("{$code}.pdf", "%PDF-1.4 {$code}");
            $this->actingAs($student)
                ->post("/mahasiswa/evidences/{$indicators[$code]->id}", ['file' => $file])
                ->assertRedirect('/mahasiswa/dashboard');
        }

        // Penilai returns K4 without notes -> validation error
        $evK4 = Evidence::where('user_id', $student->id)->where('indicator_id', $indicators['K4']->id)->firstOrFail();
        $this->actingAs($penilai)
            ->post("/penilai/evidences/{$evK4->id}/return", ['notes' => ''])
            ->assertSessionHasErrors('notes');

        // Penilai returns K4 with reason -> status becomes belum_tersedia
        $this->actingAs($penilai)
            ->post("/penilai/evidences/{$evK4->id}/return", ['notes' => 'Slide tidak terbaca, unggah ulang PDF.'])
            ->assertRedirect('/penilai/dashboard');
        $evK4->refresh();
        $this->assertSame(Evidence::STATUS_BELUM_TERSEDIA, $evK4->status);
        $this->assertNull($evK4->score);

        // Student re-uploads K4
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$indicators['K4']->id}", [
                'file' => UploadedFile::fake()->createWithContent('k4_fixed.pdf', '%PDF-1.4 Slide Fixed'),
            ])
            ->assertRedirect('/mahasiswa/dashboard');

        // Penilai verifies all 5 with K2 = 68, others = 85 -> R3 Siap Bersyarat + R7_K2
        foreach (['K1' => 85, 'K2' => 68, 'K3' => 90, 'K4' => 80, 'K5' => 82] as $code => $score) {
            $ev = Evidence::where('user_id', $student->id)->where('indicator_id', $indicators[$code]->id)->firstOrFail();
            $this->actingAs($penilai)
                ->post("/penilai/evidences/{$ev->id}/verify", [
                    'score' => $score,
                    'notes' => "Rubrik {$code} dinilai {$score}",
                ])
                ->assertRedirect('/penilai/dashboard');
        }

        $latest = Evaluation::where('user_id', $student->id)->where('is_latest', true)->with('traces.rule')->firstOrFail();
        $this->assertSame(Evaluation::CATEGORY_SIAP_BERSYARAT, $latest->final_category);
        $this->assertSame('Perbaikan 1 indikator teknis', $latest->final_detail);
        $this->assertSame(['R3', 'R7_K2'], $latest->traces->pluck('rule.rule_code')->all());

        // Mahasiswa views 3-tab evaluation page
        $this->actingAs($student)
            ->get('/mahasiswa/evaluations')
            ->assertOk()
            ->assertSee($latest->case_id)
            ->assertSee('Siap Bersyarat')
            ->assertSee('R3')
            ->assertSee('R7_K2')
            ->assertSee('Klinik Normalisasi ERD');

        // Penilai raises K2 to 80 -> R2 Siap Magang
        $evK2 = Evidence::where('user_id', $student->id)->where('indicator_id', $indicators['K2']->id)->firstOrFail();
        $this->actingAs($penilai)
            ->post("/penilai/evidences/{$evK2->id}/verify", [
                'score' => 80,
                'notes' => 'Sudah diperbaiki',
            ])
            ->assertRedirect('/penilai/dashboard');

        $finalEval = Evaluation::where('user_id', $student->id)->where('is_latest', true)->with('traces.rule')->firstOrFail();
        $this->assertSame(Evaluation::CATEGORY_SIAP_MAGANG, $finalEval->final_category);
        $this->assertSame(['R2'], $finalEval->traces->pluck('rule.rule_code')->all());

        // Student re-uploads K1 -> live K1 resets to belum_diverifikasi and latest evaluation becomes Gate R1,
        // while previous $finalEval snapshot stays preserved
        $this->actingAs($student)
            ->post("/mahasiswa/evidences/{$indicators['K1']->id}", [
                'file' => UploadedFile::fake()->createWithContent('srs_v2.pdf', '%PDF-1.4 SRS V2'),
            ])
            ->assertRedirect('/mahasiswa/dashboard');

        $evK1 = Evidence::where('user_id', $student->id)->where('indicator_id', $indicators['K1']->id)->firstOrFail();
        $this->assertSame(Evidence::STATUS_BELUM_DIVERIFIKASI, $evK1->status);
        $this->assertNull($evK1->score);

        $gateAfterEdit = Evaluation::where('user_id', $student->id)->where('is_latest', true)->firstOrFail();
        $this->assertSame(Evaluation::CATEGORY_BELUM_DAPAT_DINILAI, $gateAfterEdit->final_category);
        $finalEval->refresh();
        $this->assertSame(85, $finalEval->evidence_snapshot_json['K1']['score']);
    }
}
