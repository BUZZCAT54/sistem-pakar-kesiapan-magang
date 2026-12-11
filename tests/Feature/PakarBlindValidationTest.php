<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\ExpertValidation;
use App\Models\Indicator;
use App\Models\Rule;
use App\Models\User;
use App\Services\EvaluationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PakarBlindValidationTest extends TestCase
{
    use RefreshDatabase;

    private Evaluation $evaluation;

    private User $student;

    private User $pakar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_evidences');
        Storage::fake('evaluation_snapshots');
        $this->seed(DatabaseSeeder::class);

        $this->student = User::factory()->create([
            'name' => 'Rahasia Mahasiswa PII',
            'nim_nidn' => '2417029999',
            'email' => 'rahasia.pii@uinib.ac.id',
            'role' => User::ROLE_MAHASISWA,
        ]);
        $penilai = User::where('role', User::ROLE_PENILAI)->firstOrFail();
        $this->pakar = User::where('role', User::ROLE_PAKAR)->firstOrFail();

        foreach (Indicator::orderBy('code')->get() as $indicator) {
            $path = null;
            $orig = null;
            $mime = null;
            $url = null;
            $studentNote = null;

            if ($indicator->code === 'K1') {
                $path = "user_{$this->student->id}/srs_rahasia.pdf";
                Storage::disk('private_evidences')->put($path, '%PDF-1.4 Blind Test');
                $orig = 'SRS_Rahasia_Mahasiswa_2417029999.pdf';
                $mime = 'application/pdf';
                $studentNote = 'Catatan pribadi mahasiswa dengan nama Rahasia Mahasiswa PII';
            }

            if ($indicator->code === 'K3') {
                $url = 'https://github.com/rahasiamahasiswa9999/rahasia-repo';
            }

            Evidence::create([
                'user_id' => $this->student->id,
                'indicator_id' => $indicator->id,
                'file_path' => $path,
                'file_url' => $url,
                'original_filename' => $orig,
                'mime_type' => $mime,
                'file_size' => $path ? 19 : null,
                'student_notes' => $studentNote,
                'notes' => "Catatan penilai {$indicator->code}",
                'status' => Evidence::STATUS_TERVERIFIKASI,
                'score' => $indicator->code === 'K2' ? 68 : 85,
                'verified_by' => $penilai->id,
                'verified_at' => now(),
            ]);
        }

        $this->evaluation = app(EvaluationService::class)->evaluateStudent($this->student);
    }

    public function test_pakar_blind_pages_hide_all_pii_raw_urls_sakuga_and_pre_submit_system_verdict(): void
    {
        $dashboard = $this->actingAs($this->pakar)->get('/pakar/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee($this->evaluation->case_id);
        $dashboard->assertDontSee('Rahasia Mahasiswa PII');
        $dashboard->assertDontSee('2417029999');
        $dashboard->assertDontSee('rahasia.pii@uinib.ac.id');
        $dashboard->assertDontSee('Siap Bersyarat');
        $dashboard->assertDontSee('js/sakuga/');
        $dashboard->assertDontSee('card-3d');

        $casePage = $this->actingAs($this->pakar)->get("/pakar/cases/{$this->evaluation->case_id}");
        $casePage->assertOk();
        $casePage->assertSee($this->evaluation->case_id);
        $casePage->assertSee('Bukti berupa tautan eksternal terverifikasi oleh Penilai');
        $casePage->assertDontSee('Rahasia Mahasiswa PII');
        $casePage->assertDontSee('2417029999');
        $casePage->assertDontSee('SRS_Rahasia_Mahasiswa_2417029999.pdf');
        $casePage->assertDontSee('https://github.com/rahasiamahasiswa9999/rahasia-repo');
        $casePage->assertDontSee('Catatan pribadi mahasiswa');
        $casePage->assertDontSee('Keputusan Sistem');
        $casePage->assertDontSee('Perbaikan 1 indikator teknis');
        $casePage->assertDontSee('R7_K2');
        $casePage->assertDontSee('js/sakuga/');
        $casePage->assertDontSee('card-3d');
    }

    public function test_pakar_downloads_anonymized_snapshot_file_and_completes_two_step_discrepancy_flow(): void
    {
        $download = $this->actingAs($this->pakar)
            ->get("/pakar/cases/{$this->evaluation->case_id}/evidences/K1/download");
        $download->assertOk();
        $disposition = (string) $download->headers->get('Content-Disposition');
        $this->assertStringContainsString("{$this->evaluation->case_id}_K1.pdf", $disposition);
        $this->assertStringNotContainsString('SRS_Rahasia', $disposition);

        // Step 1: Pakar submits DIFFERENT verdict ('Siap Magang' vs system 'Siap Bersyarat')
        $this->actingAs($this->pakar)
            ->post("/pakar/cases/{$this->evaluation->case_id}/judgment", [
                'expert_category' => Evaluation::CATEGORY_SIAP_MAGANG,
            ])
            ->assertRedirect("/pakar/cases/{$this->evaluation->case_id}");

        $validation = ExpertValidation::where('evaluation_id', $this->evaluation->id)
            ->where('expert_id', $this->pakar->id)
            ->firstOrFail();

        $this->assertTrue($validation->is_expert_locked);
        $this->assertSame(ExpertValidation::STATUS_PENDING_NOTES, $validation->validation_status);

        // Now system verdict & traces are revealed on the case page
        $revealed = $this->actingAs($this->pakar)->get("/pakar/cases/{$this->evaluation->case_id}");
        $revealed->assertOk();
        $revealed->assertSee('Siap Bersyarat');
        $revealed->assertSee('R7_K2');

        // Re-submitting expert_category after lock is blocked
        $this->actingAs($this->pakar)
            ->post("/pakar/cases/{$this->evaluation->case_id}/judgment", [
                'expert_category' => Evaluation::CATEGORY_SIAP_BERSYARAT,
            ])
            ->assertForbidden();

        // Discrepancy notes required
        $this->actingAs($this->pakar)
            ->post("/pakar/cases/{$this->evaluation->case_id}/discrepancy-notes", [
                'discrepancy_notes' => '',
            ])
            ->assertSessionHasErrors('discrepancy_notes');

        // Submit discrepancy notes -> completed
        $this->actingAs($this->pakar)
            ->post("/pakar/cases/{$this->evaluation->case_id}/discrepancy-notes", [
                'discrepancy_notes' => 'Skor K2=68 masih borderline namun kualitas query SQL memadai.',
            ])
            ->assertRedirect("/pakar/cases/{$this->evaluation->case_id}");

        $validation->refresh();
        $this->assertSame(ExpertValidation::STATUS_COMPLETED, $validation->validation_status);
        $this->assertSame(Evaluation::CATEGORY_SIAP_MAGANG, $validation->expert_category);
    }

    public function test_pakar_can_review_and_approve_unfrozen_rule_version(): void
    {
        $this->actingAs($this->pakar)->get('/pakar/rules')->assertOk()->assertSee('v1.0');

        $this->actingAs($this->pakar)
            ->post('/pakar/rules/v1.0/approve', [
                'expert_approval_notes' => 'Basis aturan v1.0 sesuai standar kurikulum magang SI.',
            ])
            ->assertRedirect('/pakar/rules');

        $rule = Rule::where('version', 'v1.0')->firstOrFail();
        $this->assertSame($this->pakar->id, $rule->approved_by_expert_id);
        $this->assertNotNull($rule->expert_approved_at);
    }
}
