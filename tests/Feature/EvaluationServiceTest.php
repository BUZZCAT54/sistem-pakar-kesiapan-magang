<?php

namespace Tests\Feature;

use App\Exceptions\FrozenRuleVersionException;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\Rule;
use App\Models\User;
use App\Services\EvaluationService;
use App\Services\RuleManagementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvaluationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_evidences');
        Storage::fake('evaluation_snapshots');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_evaluation_creates_sequential_case_id_snapshot_and_immutable_archive(): void
    {
        $student = User::where('role', User::ROLE_MAHASISWA)->firstOrFail();
        $penilai = User::where('role', User::ROLE_PENILAI)->firstOrFail();
        $indicators = Indicator::orderBy('code')->get();

        foreach ($indicators as $indicator) {
            $path = null;
            $ext = null;
            if ($indicator->code === 'K1') {
                $path = 'student_1/k1_srs.pdf';
                Storage::disk('private_evidences')->put($path, 'PDF-SRS-V1');
                $ext = 'pdf';
            }

            Evidence::create([
                'user_id' => $student->id,
                'indicator_id' => $indicator->id,
                'file_path' => $path,
                'file_url' => $indicator->code === 'K3' ? 'https://github.com/student/project' : null,
                'original_filename' => $ext ? 'NamaAsli_Ariq_SRS.pdf' : null,
                'mime_type' => $ext ? 'application/pdf' : null,
                'file_size' => $ext ? 11 : null,
                'notes' => 'Terpenuhi baik',
                'status' => Evidence::STATUS_TERVERIFIKASI,
                'score' => $indicator->code === 'K2' ? 68 : 85,
                'verified_by' => $penilai->id,
                'verified_at' => now(),
            ]);
        }

        $service = app(EvaluationService::class);
        $firstEval = $service->evaluateStudent($student);

        $this->assertMatchesRegularExpression('/^CASE-\d{3,}$/', $firstEval->case_id);
        $this->assertSame('CASE-'.str_pad((string) $firstEval->id, 3, '0', STR_PAD_LEFT), $firstEval->case_id);
        $this->assertSame(Evaluation::CATEGORY_SIAP_BERSYARAT, $firstEval->final_category);
        $this->assertSame('v1.0', $firstEval->rule_version);
        $this->assertTrue($firstEval->is_latest);
        $this->assertCount(2, $firstEval->traces); // R3 + R7_K2

        $snapshotPath = $firstEval->evidence_snapshot_json['K1']['snapshot_file_path'] ?? null;
        $this->assertNotNull($snapshotPath);
        Storage::disk('evaluation_snapshots')->assertExists($snapshotPath);

        // Student edits K1 later -> live evidence resets to belum_diverifikasi & new evaluation runs
        $k1 = Indicator::where('code', 'K1')->firstOrFail();
        $ev1 = Evidence::where('user_id', $student->id)->where('indicator_id', $k1->id)->firstOrFail();
        $ev1->update([
            'status' => Evidence::STATUS_BELUM_DIVERIFIKASI,
            'score' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        $secondEval = $service->evaluateStudent($student);
        $this->assertSame('CASE-'.str_pad((string) $secondEval->id, 3, '0', STR_PAD_LEFT), $secondEval->case_id);
        $this->assertNotSame($firstEval->case_id, $secondEval->case_id);
        $this->assertSame(Evaluation::CATEGORY_BELUM_DAPAT_DINILAI, $secondEval->final_category);
        $this->assertTrue($secondEval->is_latest);

        $firstEval->refresh();
        $this->assertFalse($firstEval->is_latest);
        $this->assertSame(85, $firstEval->evidence_snapshot_json['K1']['score']);
        $this->assertSame(68, $firstEval->evidence_snapshot_json['K2']['score']);
        Storage::disk('evaluation_snapshots')->assertExists($snapshotPath);
    }

    public function test_rule_management_clone_activate_freeze_and_dry_run(): void
    {
        $manager = app(RuleManagementService::class);

        $cloned = $manager->cloneVersion('v1.0', 'v1.1');
        $this->assertCount(11, $cloned);
        $this->assertSame(0, Rule::where('version', 'v1.1')->where('is_frozen', true)->count());

        $dryRun = $manager->simulateDryRun('v1.1', [
            'K1' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 80],
            'K2' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 60],
            'K3' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 65],
            'K4' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 68],
            'K5' => ['status' => Evidence::STATUS_TERVERIFIKASI, 'score' => 85],
        ]);
        $this->assertSame(Evaluation::CATEGORY_BELUM_SIAP_MAGANG, $dryRun['final_category']);
        $this->assertSame('R6', $dryRun['winning_rule_code']);
        $this->assertSame(0, Evaluation::count());

        $manager->freezeVersion('v1.0');
        $this->assertSame(11, Rule::where('version', 'v1.0')->where('is_frozen', true)->count());

        $manager->activateVersion('v1.1');
        $this->assertSame(11, Rule::where('version', 'v1.1')->where('is_active', true)->count());
        $this->assertSame(0, Rule::where('version', 'v1.0')->where('is_active', true)->count());

        $this->expectException(FrozenRuleVersionException::class);
        $frozenRule = Rule::where('version', 'v1.0')->where('rule_code', 'R2')->firstOrFail();
        $frozenRule->update(['priority' => 99]);
    }
}
