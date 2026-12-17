<?php

namespace Tests\Feature;

use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Pemeliharaan terjadwal',
            'message' => 'TuNotes akan menjalani pemeliharaan singkat.',
            'type' => 'pemeliharaan',
            'target' => 'all',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i'),
        ], $overrides);
    }

    public function test_guest_dan_mahasiswa_tidak_bisa_akses(): void
    {
        $this->getJson('/api/admin/notifications')->assertUnauthorized();

        $mahasiswa = User::factory()->create(['role' => 'user']);
        $this->actingAs($mahasiswa)->getJson('/api/admin/notifications')->assertForbidden();
        $this->actingAs($mahasiswa)->postJson('/api/admin/notifications', $this->payload())->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/notifications')->assertForbidden();
    }

    public function test_crud_lengkap_notifikasi(): void
    {
        $admin = $this->admin();
        User::factory()->count(2)->create();

        $created = $this->actingAs($admin)->postJson('/api/admin/notifications', $this->payload())
            ->assertCreated()
            ->assertHeader('Location', url('/api/admin/notifications/1'))
            ->assertJsonPath('status', 'terjadwal')
            ->assertJsonPath('target_label', 'Semua pengguna')
            ->assertJsonPath('recipients_count', 3)
            ->json();

        $this->actingAs($admin)->getJson('/api/admin/notifications')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('stats.total', 1)
            ->assertJsonPath('stats.scheduled', 1);

        $this->actingAs($admin)->getJson("/api/admin/notifications/{$created['id']}")->assertOk()
            ->assertJsonPath('title', 'Pemeliharaan terjadwal');

        $this->actingAs($admin)->patchJson("/api/admin/notifications/{$created['id']}", ['target' => 'mahasiswa'])
            ->assertOk()->assertJsonPath('target', 'mahasiswa')->assertJsonPath('recipients_count', 2);

        $this->actingAs($admin)->deleteJson("/api/admin/notifications/{$created['id']}")->assertNoContent();
        $this->actingAs($admin)->getJson("/api/admin/notifications/{$created['id']}")->assertNotFound();
    }

    public function test_filter_status_dan_terkirim_tidak_bisa_diubah(): void
    {
        $admin = $this->admin();
        $sent = SystemNotification::create($this->payload([
            'title' => 'Ajak teman', 'scheduled_at' => now()->subDay(),
        ]));
        SystemNotification::create($this->payload());

        $this->actingAs($admin)->getJson('/api/admin/notifications?status=terkirim')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Ajak teman')
            ->assertJsonPath('stats.sent_this_month', now()->subDay()->isSameMonth(now()) ? 1 : 0);
        $this->actingAs($admin)->getJson('/api/admin/notifications?status=terjadwal')
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin)->patchJson("/api/admin/notifications/{$sent->id}", ['title' => 'x'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Notifikasi yang sudah terkirim tidak dapat diubah.');

        // tapi tetap bisa dihapus
        $this->actingAs($admin)->deleteJson("/api/admin/notifications/{$sent->id}")->assertNoContent();
    }

    public function test_validasi_notifikasi(): void
    {
        $this->actingAs($this->admin())->postJson('/api/admin/notifications', [
            'type' => 'promo',
            'target' => 'dosen',
            'scheduled_at' => now()->subDay()->format('Y-m-d H:i'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'message', 'type', 'target', 'scheduled_at']);
    }

    public function test_halaman_admin_bisa_dibuka_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin/notifications')->assertOk()->assertSee('Manajemen Notifikasi');
    }
}
