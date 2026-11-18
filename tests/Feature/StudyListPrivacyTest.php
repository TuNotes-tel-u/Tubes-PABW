<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyListPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function semester(User $user, string $nama = '2026 Ganjil'): Semester
    {
        return Semester::create(['user_id' => $user->id, 'nama' => $nama]);
    }

    private function course(User $user, array $overrides = []): Course
    {
        return Course::create(array_merge([
            'user_id' => $user->id,
            'semester_id' => $this->semester($user)->id,
            'code' => 'IF101',
            'name' => 'Pengembangan Aplikasi Web',
            'sks' => 3,
        ], $overrides));
    }

    public function test_guest_tidak_bisa_mengakses_api_study_list(): void
    {
        $this->getJson('/api/study-list')->assertUnauthorized();
        $this->getJson('/api/semesters')->assertUnauthorized();
        $this->postJson('/api/study-list', [])->assertUnauthorized();
        $this->postJson('/api/semesters', [])->assertUnauthorized();
    }

    public function test_user_hanya_melihat_semester_dan_mata_kuliah_miliknya(): void
    {
        $budi = $this->user();
        $sari = $this->user();

        $courseBudi = $this->course($budi, ['name' => 'Basis Data']);
        $this->course($sari, ['name' => 'Jaringan Komputer']);

        $this->actingAs($budi)->getJson('/api/study-list?per_page=100')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $courseBudi->id);

        $this->actingAs($budi)->getJson('/api/semesters')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $courseBudi->semester_id);
    }

    public function test_user_tidak_bisa_melihat_mengubah_atau_menghapus_mata_kuliah_user_lain(): void
    {
        $budi = $this->user();
        $sari = $this->user();
        $courseSari = $this->course($sari);

        $this->actingAs($budi)->getJson('/api/study-list/' . $courseSari->id)
            ->assertNotFound();

        $this->actingAs($budi)->patchJson('/api/study-list/' . $courseSari->id, ['name' => 'Diubah'])
            ->assertNotFound();

        $this->actingAs($budi)->deleteJson('/api/study-list/' . $courseSari->id)
            ->assertNotFound();

        $this->assertDatabaseHas('courses', [
            'id' => $courseSari->id,
            'name' => 'Pengembangan Aplikasi Web',
        ]);
    }

    public function test_store_menyimpan_pemilik_dan_menolak_semester_user_lain(): void
    {
        $budi = $this->user();
        $sari = $this->user();
        $semesterSari = $this->semester($sari);

        $this->actingAs($budi)->postJson('/api/study-list', [
            'semester_id' => $semesterSari->id,
            'code' => 'IF101',
            'name' => 'Basis Data',
            'sks' => 3,
        ])->assertUnprocessable()->assertJsonValidationErrors('semester_id');

        $response = $this->actingAs($budi)->postJson('/api/study-list', [
            'semester_id' => $this->semester($budi)->id,
            'code' => 'IF101',
            'name' => 'Basis Data',
            'sks' => 3,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('courses', [
            'id' => $response->json('id'),
            'user_id' => $budi->id,
        ]);
    }

    public function test_kode_mata_kuliah_yang_sama_boleh_dipakai_user_berbeda(): void
    {
        $budi = $this->user();
        $sari = $this->user();

        // Dipakai bersama di helper course(): dua user memakai kode IF101.
        $this->course($budi);
        $this->course($sari);

        $this->assertSame(2, Course::where('code', 'IF101')->count());
    }
}
