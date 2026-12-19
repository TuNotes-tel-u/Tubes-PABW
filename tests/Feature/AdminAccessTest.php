<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'email' => $role . '@tunotes.test',
            'password_hash' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
        ]);
    }

    public function test_admin_diarahkan_ke_halaman_admin_setelah_login(): void
    {
        $this->makeUser('admin');

        $this->post('/login', [
            'email' => 'admin@tunotes.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.policies.page'));
    }

    public function test_super_admin_diarahkan_ke_halaman_admin_setelah_login(): void
    {
        $this->makeUser('super_admin');

        $this->post('/login', [
            'email' => 'super_admin@tunotes.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.policies.page'));
    }

    public function test_user_biasa_tetap_diarahkan_ke_dashboard(): void
    {
        $this->makeUser('user');

        $this->post('/login', [
            'email' => 'user@tunotes.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_admin_bisa_membuka_halaman_panduan_dan_kebijakan(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.policies.page'))
            ->assertOk()
            ->assertSee('Panduan &amp; Kebijakan Platform', false)
            ->assertSee('js/admin-policies.js', false);
    }

    public function test_user_biasa_ditolak_di_halaman_admin(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)
            ->get(route('admin.policies.page'))
            ->assertForbidden();
    }

    public function test_admin_yang_membuka_dashboard_diarahkan_ke_halaman_admin(): void
    {
        $admin = $this->makeUser('super_admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.policies.page'));
    }
}
