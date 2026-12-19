<?php

namespace Tests\Feature;

use App\Models\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PolicyApiTest extends TestCase
{
    use RefreshDatabase;

    private function policy(array $overrides = []): Policy
    {
        return Policy::factory()->create($overrides);
    }

    public function test_index_mengembalikan_daftar_json_dengan_content_type_json(): void
    {
        $this->policy(['title' => 'Panduan Komunitas', 'category' => 'Panduan']);
        $this->policy(['title' => 'Kebijakan Privasi', 'category' => 'Kebijakan']);

        $response = $this->getJson('/api/' . rawurlencode('Panduan & Kebijakan'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_index_memfilter_berdasarkan_category(): void
    {
        $this->policy(['title' => 'Panduan Komunitas', 'category' => 'Panduan']);
        $this->policy(['title' => 'Panduan Upload Catatan', 'category' => 'Panduan']);
        $this->policy(['title' => 'Kebijakan Privasi', 'category' => 'Kebijakan']);

        $this->getJson('/api/' . rawurlencode('Panduan & Kebijakan') . '?category=Panduan')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.category', 'Panduan')
            ->assertJsonPath('data.1.category', 'Panduan');
    }

    public function test_index_mencari_nama_dokumen_dengan_like(): void
    {
        $this->policy(['title' => 'Panduan Upload Catatan', 'category' => 'Panduan']);
        $this->policy(['title' => 'Kebijakan Privasi', 'category' => 'Kebijakan']);

        $this->getJson('/api/' . rawurlencode('Panduan & Kebijakan') . '?search=upload')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Panduan Upload Catatan');
    }

    public function test_index_bisa_menggabungkan_filter_category_dan_search(): void
    {
        $this->policy(['title' => 'Panduan Upload Catatan', 'category' => 'Panduan']);
        $this->policy(['title' => 'Panduan Komunitas', 'category' => 'Panduan']);
        $this->policy(['title' => 'Panduan Fitur AI', 'category' => 'Kebijakan']);

        $this->getJson('/api/' . rawurlencode('Panduan & Kebijakan') . '?category=Panduan&search=upload')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Panduan Upload Catatan');
    }

    public function test_show_mengembalikan_satu_dokumen_dengan_route_model_binding(): void
    {
        $policy = $this->policy(['title' => 'Kebijakan Privasi', 'reads_count' => 5016]);

        $this->getJson('/api/' . rawurlencode('Panduan & Kebijakan') . '/' . $policy->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $policy->id)
            ->assertJsonPath('data.title', 'Kebijakan Privasi')
            ->assertJsonPath('data.reads_count', 5016);
    }

    public function test_show_id_tidak_ditemukan_mengembalikan_404_json_bukan_html(): void
    {
        $response = $this->getJson('/api/' . rawurlencode('Panduan & Kebijakan') . '/999');

        $response->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Panduan & Kebijakan tidak ditemukan.');
    }

    public function test_404_tetap_json_tanpa_header_accept(): void
    {
        $response = $this->get('/api/' . rawurlencode('Panduan & Kebijakan') . '/999');

        $response->assertNotFound()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_alias_panduan_kebijakan_dan_nama_route_tersedia(): void
    {
        $policy = $this->policy(['title' => 'Panduan Komunitas']);

        $this->assertTrue(Route::has('Panduan & Kebijakan.index'));
        $this->assertTrue(Route::has('Panduan & Kebijakan.store'));
        $this->assertTrue(Route::has('Panduan & Kebijakan.show'));
        $this->assertTrue(Route::has('Panduan & Kebijakan.update'));
        $this->assertTrue(Route::has('Panduan & Kebijakan.destroy'));
        $this->assertTrue(Route::has('panduan-kebijakan.index'));
        $this->assertTrue(Route::has('panduan-kebijakan.show'));

        $this->getJson('/api/panduan-kebijakan')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/panduan-kebijakan/' . $policy->id)
            ->assertOk()
            ->assertJsonPath('data.id', $policy->id);
    }

    public function test_store_membuat_dokumen_dan_mengembalikan_201_dengan_location(): void
    {
        $payload = [
            'title' => 'Panduan Upload Video',
            'category' => 'Panduan',
            'version' => 'v1.0',
            'description' => 'Aturan mengunggah video pembelajaran.',
            'content' => '# Panduan Upload Video\n\nPastikan video sesuai topik.',
            'status' => 'active',
            'reads_count' => 12,
            'show_on_first_use' => true,
        ];

        $response = $this->postJson('/api/' . rawurlencode('Panduan & Kebijakan'), $payload);

        $response->assertCreated()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('data.title', 'Panduan Upload Video')
            ->assertJsonPath('data.slug', 'panduan-upload-video')
            ->assertJsonPath('data.category', 'Panduan')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.reads_count', 12)
            ->assertJsonPath('data.show_on_first_use', true);

        $this->assertNotNull($response->headers->get('Location'));
        $this->assertStringContainsString('/api/', $response->headers->get('Location'));
        $this->assertStringEndsWith('/' . $response->json('data.id'), $response->headers->get('Location'));
        $this->assertSame(
            route('Panduan & Kebijakan.show', ['policy' => $response->json('data.id')]),
            $response->headers->get('Location'),
        );

        $this->assertDatabaseHas('policies', [
            'title' => 'Panduan Upload Video',
            'slug' => 'panduan-upload-video',
            'status' => 'active',
        ]);
    }

    public function test_store_otomatis_mengisi_default_dan_slug_unik(): void
    {
        $this->policy(['title' => 'Panduan Komunitas', 'slug' => 'panduan-komunitas']);

        $response = $this->postJson('/api/panduan-kebijakan', [
            'title' => 'Panduan Komunitas',
            'category' => 'Panduan',
            'content' => 'Isi panduan.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'panduan-komunitas-2')
            ->assertJsonPath('data.version', 'v1.0')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.reads_count', 0)
            ->assertJsonPath('data.show_on_first_use', false);
    }

    public function test_store_gagal_validasi_mengembalikan_422_dan_errors_per_field(): void
    {
        $response = $this->postJson('/api/' . rawurlencode('Panduan & Kebijakan'), [
            'title' => str_repeat('a', 210),
            'category' => '',
            'status' => 'unknown',
            'reads_count' => -5,
        ]);

        $response->assertStatus(422)
            ->assertHeader('content-type', 'application/json')
            ->assertJsonValidationErrors(['title', 'category', 'content', 'status', 'reads_count']);
    }

    public function test_store_menolak_slug_duplikat_dan_field_tidak_dikenal_diabaikan(): void
    {
        $this->policy(['slug' => 'panduan-komunitas']);

        $this->postJson('/api/panduan-kebijakan', [
            'title' => 'Dokumen Lain',
            'category' => 'Panduan',
            'content' => 'Isi.',
            'slug' => 'panduan-komunitas',
        ])->assertStatus(422)->assertJsonValidationErrors(['slug']);

        $response = $this->postJson('/api/panduan-kebijakan', [
            'title' => 'Dokumen Aman',
            'category' => 'Panduan',
            'content' => 'Isi.',
            'id' => 999,
            'not_a_column' => 'diabaikan',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Dokumen Aman');

        $this->assertDatabaseMissing('policies', ['id' => 999]);
        $this->assertDatabaseHas('policies', ['title' => 'Dokumen Aman']);
    }

    public function test_update_patch_parsial_tidak_mengosongkan_field_lain(): void
    {
        $policy = $this->policy([
            'title' => 'Panduan Komunitas',
            'slug' => 'panduan-komunitas',
            'category' => 'Panduan',
            'version' => 'v1.2',
            'description' => 'Deskripsi lama.',
            'content' => 'Isi lama.',
            'status' => 'active',
            'reads_count' => 4218,
        ]);

        $response = $this->patchJson('/api/' . rawurlencode('Panduan & Kebijakan') . '/' . $policy->id, [
            'reads_count' => 4300,
            'status' => 'draft',
        ]);

        $response->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('data.id', $policy->id)
            ->assertJsonPath('data.reads_count', 4300)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.title', 'Panduan Komunitas')
            ->assertJsonPath('data.slug', 'panduan-komunitas')
            ->assertJsonPath('data.category', 'Panduan')
            ->assertJsonPath('data.version', 'v1.2')
            ->assertJsonPath('data.description', 'Deskripsi lama.')
            ->assertJsonPath('data.content', 'Isi lama.');
    }

    public function test_update_put_dan_validasi_slug_unik_mengabaikan_dokumen_sendiri(): void
    {
        $policy = $this->policy(['title' => 'Panduan Komunitas', 'slug' => 'panduan-komunitas']);
        $other = $this->policy(['title' => 'Kebijakan Privasi', 'slug' => 'kebijakan-privasi']);

        $this->putJson('/api/Panduan%20&%20Kebijakan/' . $policy->id, [
            'title' => 'Panduan Komunitas Baru',
            'slug' => 'panduan-komunitas',
            'content' => 'Isi baru.',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Panduan Komunitas Baru')
            ->assertJsonPath('data.content', 'Isi baru.');

        $this->patchJson('/api/panduan-kebijakan/' . $policy->id, [
            'slug' => $other->slug,
        ])->assertStatus(422)->assertJsonValidationErrors(['slug']);

        $this->patchJson('/api/panduan-kebijakan/' . $policy->id, [
            'status' => 'invalid',
        ])->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_update_dan_destroy_id_tidak_ditemukan_mengembalikan_404_json(): void
    {
        $this->patchJson('/api/' . rawurlencode('Panduan & Kebijakan') . '/999', ['title' => 'X'])
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Panduan & Kebijakan tidak ditemukan.');

        $this->deleteJson('/api/' . rawurlencode('Panduan & Kebijakan') . '/999')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('message', 'Panduan & Kebijakan tidak ditemukan.');
    }

    public function test_destroy_menghapus_baris_dan_mengembalikan_204_tanpa_body(): void
    {
        $policy = $this->policy(['title' => 'Akan Dihapus']);

        $response = $this->deleteJson('/api/' . rawurlencode('Panduan & Kebijakan') . '/' . $policy->id);

        $response->assertNoContent();
        $this->assertSame('', $response->getContent());
        $this->assertDatabaseMissing('policies', ['id' => $policy->id]);
    }

    public function test_route_api_resource_tidak_duplikat(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/')
                && (str_contains($route->uri(), 'Panduan & Kebijakan') || str_contains($route->uri(), 'panduan-kebijakan')))
            ->map(fn ($route) => implode(',', $route->methods()) . '|' . $route->uri())
            ->all();

        $this->assertCount(10, $routes);
        $this->assertCount(count($routes), array_unique($routes));
    }
}
