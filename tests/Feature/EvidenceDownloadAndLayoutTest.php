<?php

namespace Tests\Feature;

use App\Models\Evidence;
use App\Models\Indicator;
use App\Models\User;
use Database\Seeders\IndicatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvidenceDownloadAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_evidences');
        $this->seed(IndicatorSeeder::class);
    }

    public function test_private_evidence_download_rbac_and_security_headers(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $otherMahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $penilai = User::factory()->penilai()->create();
        $pakar = User::factory()->pakar()->create();
        $admin = User::factory()->admin()->create();

        $indicator = Indicator::where('code', 'K1')->firstOrFail();
        $path = 'user_'.$owner->id.'/k1_srs.pdf';
        Storage::disk('private_evidences')->put($path, '%PDF-1.4 test payload');

        $evidence = Evidence::create([
            'user_id' => $owner->id,
            'indicator_id' => $indicator->id,
            'file_path' => $path,
            'original_filename' => 'SRS_Ariq.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 21,
            'status' => Evidence::STATUS_BELUM_DIVERIFIKASI,
        ]);

        foreach ([$owner, $penilai, $admin] as $authorized) {
            $resp = $this->actingAs($authorized)->get("/evidences/{$evidence->id}/download");
            $resp->assertOk();
            $this->assertStringContainsString('attachment', (string) $resp->headers->get('Content-Disposition'));
            $resp->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $this->actingAs($otherMahasiswa)->get("/evidences/{$evidence->id}/download")->assertForbidden();
        $this->actingAs($pakar)->get("/evidences/{$evidence->id}/download")->assertForbidden();

        Auth::logout();
        $this->get("/evidences/{$evidence->id}/download")->assertRedirect('/login');
    }

    public function test_landing_page_uses_sakuga_palette_without_sakuga_toggle(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Sistem Pakar', false);
        $response->assertSee('js/sakuga/button.js', false);
        $response->assertDontSee('<sakuga-toggle', false);
    }

    public function test_blind_layout_strictly_omits_sakuga_and_3d_classes(): void
    {
        $html = view('layouts.blind', ['slot' => '<p>Konten Blind</p>'])->render();

        $this->assertStringContainsString('blind-mode', $html);
        $this->assertStringNotContainsString('js/sakuga/', $html);
        $this->assertStringNotContainsString('sakuga-bridge.js', $html);
        $this->assertStringNotContainsString('card-3d', $html);
        $this->assertStringNotContainsString('<sakuga-', $html);
    }
}
