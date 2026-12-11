<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\ExpertValidation;
use App\Models\Indicator;
use App\Models\Rule;
use App\Models\SusResponse;
use App\Models\User;
use App\Services\EvaluationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndSusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    }

    public function test_admin_can_manage_users_but_cannot_delete_user_with_research_records_or_last_admin(): void
    {
        $this->actingAs($this->admin)->get('/admin/users')->assertOk();

        // Create new user with pakar role
        $this->actingAs($this->admin)
            ->post('/admin/users', [
                'name' => 'Pakar Baru',
                'nim_nidn' => '198801012015041009',
                'email' => 'pakar.baru@uinib.ac.id',
                'role' => User::ROLE_PAKAR,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect('/admin/users');

        $newPakar = User::where('email', 'pakar.baru@uinib.ac.id')->firstOrFail();

        // Fresh user without research records can be deleted
        $this->actingAs($this->admin)
            ->delete("/admin/users/{$newPakar->id}")
            ->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $newPakar->id]);

        // Last admin cannot be deleted
        $this->actingAs($this->admin)
            ->delete("/admin/users/{$this->admin->id}")
            ->assertSessionHasErrors('user_delete');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        // Student with evaluation record cannot be deleted
        $student = User::where('role', User::ROLE_MAHASISWA)->firstOrFail();
        $penilai = User::where('role', User::ROLE_PENILAI)->firstOrFail();
        foreach (Indicator::all() as $ind) {
            Evidence::create([
                'user_id' => $student->id,
                'indicator_id' => $ind->id,
                'file_url' => 'https://example.com/bukti',
                'status' => Evidence::STATUS_TERVERIFIKASI,
                'score' => 85,
                'verified_by' => $penilai->id,
                'verified_at' => now(),
            ]);
        }
        app(EvaluationService::class)->evaluateStudent($student);

        $this->actingAs($this->admin)
            ->delete("/admin/users/{$student->id}")
            ->assertSessionHasErrors('user_delete');
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_admin_can_clone_edit_simulate_and_freeze_rules_and_mutations_on_frozen_fail(): void
    {
        $this->actingAs($this->admin)->get('/admin/rules')->assertOk();

        // Dry-run simulator on v1.0
        $sim = $this->actingAs($this->admin)->post('/admin/rules/simulate', [
            'version' => 'v1.0',
            'scores' => ['K1' => 80, 'K2' => 60, 'K3' => 85, 'K4' => 65, 'K5' => 90],
            'statuses' => [
                'K1' => 'terverifikasi',
                'K2' => 'terverifikasi',
                'K3' => 'terverifikasi',
                'K4' => 'terverifikasi',
                'K5' => 'terverifikasi',
            ],
        ]);
        $sim->assertOk();
        $sim->assertSee('Belum Siap Magang');
        $sim->assertSee('R6');

        // Freeze v1.0
        $this->actingAs($this->admin)
            ->post('/admin/rules/v1.0/freeze')
            ->assertRedirect('/admin/rules?version=v1.0');
        $this->assertSame(11, Rule::where('version', 'v1.0')->where('is_frozen', true)->count());

        // Attempt to update frozen rule via Admin UI/endpoint -> blocked
        $r2 = Rule::where('version', 'v1.0')->where('rule_code', 'R2')->firstOrFail();
        $this->actingAs($this->admin)
            ->put("/admin/rules/{$r2->id}", [
                'priority' => 2,
                'conclusion_category' => Evaluation::CATEGORY_SIAP_MAGANG,
                'conclusion_detail' => 'Diubah ilegal',
                'teknis_op' => 'eq',
                'teknis_val' => 0,
                'nonteknis_op' => 'eq',
                'nonteknis_val' => 0,
            ])
            ->assertSessionHasErrors('rule');
        $this->assertNotSame('Diubah ilegal', $r2->fresh()->conclusion_detail);

        // Clone v1.0 -> v1.1 (unfrozen)
        $this->actingAs($this->admin)
            ->post('/admin/rules/clone', [
                'source_version' => 'v1.0',
                'new_version' => 'v1.1',
            ])
            ->assertRedirect('/admin/rules?version=v1.1');
        $this->assertCount(11, Rule::where('version', 'v1.1')->where('is_frozen', false)->get());
    }

    public function test_admin_validation_csv_export_omits_pii_flags_borderline_and_escapes_formulas(): void
    {
        $student = User::factory()->create([
            'name' => 'Nama Mahasiswa Rahasia CSV',
            'nim_nidn' => '2417028888',
            'email' => 'rahasia.csv@uinib.ac.id',
            'role' => User::ROLE_MAHASISWA,
        ]);
        $penilai = User::where('role', User::ROLE_PENILAI)->firstOrFail();
        $pakar = User::where('role', User::ROLE_PAKAR)->firstOrFail();

        foreach (Indicator::orderBy('code')->get() as $ind) {
            Evidence::create([
                'user_id' => $student->id,
                'indicator_id' => $ind->id,
                'file_url' => 'https://github.com/rahasia/repo',
                'status' => Evidence::STATUS_TERVERIFIKASI,
                'score' => $ind->code === 'K2' ? 68 : 85,
                'verified_by' => $penilai->id,
                'verified_at' => now(),
            ]);
        }

        $eval = app(EvaluationService::class)->evaluateStudent($student);

        ExpertValidation::create([
            'evaluation_id' => $eval->id,
            'expert_id' => $pakar->id,
            'expert_category' => Evaluation::CATEGORY_SIAP_MAGANG,
            'is_expert_locked' => true,
            'discrepancy_notes' => '=CMD("calc") borderline note',
            'validation_status' => ExpertValidation::STATUS_COMPLETED,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/exports/validation-csv');
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('case_id,rule_version,expert_code', $csv);
        $this->assertStringContainsString($eval->case_id, $csv);
        $this->assertStringContainsString("EXP-{$pakar->id}", $csv);
        $this->assertStringContainsString('"R3; R7_K2"', $csv);
        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertStringNotContainsString('Nama Mahasiswa Rahasia CSV', $csv);
        $this->assertStringNotContainsString('2417028888', $csv);
        $this->assertStringNotContainsString('rahasia.csv@uinib.ac.id', $csv);
    }

    public function test_sus_questionnaire_access_single_submission_and_admin_report(): void
    {
        $mahasiswa = User::where('role', User::ROLE_MAHASISWA)->firstOrFail();
        $penilai = User::where('role', User::ROLE_PENILAI)->firstOrFail();
        $pakar = User::where('role', User::ROLE_PAKAR)->firstOrFail();

        // Admin report handles 0 responses safely
        $this->actingAs($this->admin)
            ->get('/admin/sus')
            ->assertOk()
            ->assertSee('0.00');

        // Pakar & Admin cannot submit SUS
        $this->actingAs($pakar)->get('/sus')->assertForbidden();
        $this->actingAs($this->admin)->get('/sus')->assertForbidden();

        // Mahasiswa submits 10 items -> score 75.00
        $payload = [
            'q1' => 4, 'q2' => 2, 'q3' => 4, 'q4' => 2, 'q5' => 4,
            'q6' => 2, 'q7' => 4, 'q8' => 2, 'q9' => 4, 'q10' => 2,
            'notes' => 'Alur evaluasi jelas.',
        ];
        $this->actingAs($mahasiswa)->post('/sus', $payload)->assertRedirect('/sus');
        $this->assertDatabaseHas('sus_responses', [
            'user_id' => $mahasiswa->id,
            'respondent_role' => User::ROLE_MAHASISWA,
            'sus_score' => 75.00,
        ]);

        // Duplicate submission blocked
        $this->actingAs($mahasiswa)->post('/sus', $payload)->assertSessionHasErrors('sus');
        $this->assertSame(1, SusResponse::where('user_id', $mahasiswa->id)->count());

        // Penilai submits 10 items -> score 100.00
        $this->actingAs($penilai)->post('/sus', [
            'q1' => 5, 'q2' => 1, 'q3' => 5, 'q4' => 1, 'q5' => 5,
            'q6' => 1, 'q7' => 5, 'q8' => 1, 'q9' => 5, 'q10' => 1,
        ])->assertRedirect('/sus');

        // Mean = (75 + 100) / 2 = 87.50
        $this->actingAs($this->admin)
            ->get('/admin/sus')
            ->assertOk()
            ->assertSee('87.50')
            ->assertSee('Unggul');
    }
}
