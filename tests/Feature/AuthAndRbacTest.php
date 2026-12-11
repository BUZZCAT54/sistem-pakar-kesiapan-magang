<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_always_assigns_mahasiswa_even_if_role_injected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Mahasiswa',
            'nim_nidn' => '2417020099',
            'email' => 'budi@uinib.ac.id',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@uinib.ac.id')->firstOrFail();
        $this->assertSame(User::ROLE_MAHASISWA, $user->role);
        $this->assertSame('2417020099', $user->nim_nidn);
    }

    public function test_dashboard_redirects_each_role_to_its_home_route(): void
    {
        $cases = [
            User::ROLE_MAHASISWA => '/mahasiswa/dashboard',
            User::ROLE_PENILAI => '/penilai/dashboard',
            User::ROLE_PAKAR => '/pakar/dashboard',
            User::ROLE_ADMIN => '/admin/dashboard',
        ];

        foreach ($cases as $role => $expectedPath) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertRedirect($expectedPath);
        }
    }

    public function test_role_middleware_enforces_strict_403_isolation(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $penilai = User::factory()->create(['role' => User::ROLE_PENILAI]);
        $pakar = User::factory()->create(['role' => User::ROLE_PAKAR]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($mahasiswa)->get('/penilai/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/pakar/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($penilai)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($penilai)->get('/pakar/dashboard')->assertForbidden();
        $this->actingAs($penilai)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($pakar)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($pakar)->get('/penilai/dashboard')->assertForbidden();
        $this->actingAs($pakar)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($admin)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/penilai/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/pakar/dashboard')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_on_protected_routes(): void
    {
        $this->get('/mahasiswa/dashboard')->assertRedirect('/login');
        $this->get('/penilai/dashboard')->assertRedirect('/login');
        $this->get('/pakar/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_reduced_motion_preference_persists_in_session(): void
    {
        $this->postJson('/preferences/reduced-motion', ['minimal_motion' => true])
            ->assertOk()
            ->assertJson(['minimal_motion' => true]);

        $this->assertTrue((bool) session('minimal_motion'));
    }
}
