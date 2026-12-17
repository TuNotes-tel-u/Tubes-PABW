<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseEntry;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailStudyListTest extends TestCase
{
    use RefreshDatabase;

    private function course(User $user, array $overrides = []): Course
    {
        $semester = Semester::create(['user_id' => $user->id, 'nama' => '2026 Ganjil']);

        return Course::create(array_merge([
            'user_id' => $user->id,
            'semester_id' => $semester->id,
            'code' => 'MAT101',
            'name' => 'Calculus I',
            'sks' => 3,
        ], $overrides));
    }

    public function test_guest_tidak_bisa_akses_entries(): void
    {
        $course = $this->course(User::factory()->create());

        $this->getJson("/api/study-list/{$course->id}/entries")->assertUnauthorized();
        $this->postJson("/api/study-list/{$course->id}/entries", [])->assertUnauthorized();
    }

    public function test_crud_lengkap_note_dan_homework(): void
    {
        $user = User::factory()->create();
        $course = $this->course($user);
        $base = "/api/study-list/{$course->id}/entries";

        // Create note
        $note = $this->actingAs($user)->postJson($base, [
            'type' => 'note',
            'title' => 'Introduction to Limits',
            'content' => 'Limit adalah dasar kalkulus.',
            'entry_date' => '2026-10-15',
        ])->assertCreated()
            ->assertHeader('Location', url("{$base}/1"))
            ->assertJsonPath('type', 'note')
            ->assertJsonPath('entry_date', '2026-10-15')
            ->json();

        // Create homework
        $this->actingAs($user)->postJson($base, [
            'type' => 'homework',
            'title' => 'Latihan turunan',
            'entry_date' => '2026-12-20',
        ])->assertCreated()->assertJsonPath('is_done', false);

        // Read + filter type
        $this->actingAs($user)->getJson($base)->assertOk()->assertJsonCount(2);
        $this->actingAs($user)->getJson("{$base}?type=note")->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.title', 'Introduction to Limits');
        $this->actingAs($user)->getJson("{$base}?type=homework")->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.title', 'Latihan turunan');
        $this->actingAs($user)->getJson("{$base}/{$note['id']}")->assertOk()
            ->assertJsonPath('title', 'Introduction to Limits');

        // Update sebagian field
        $this->actingAs($user)->patchJson("{$base}/{$note['id']}", ['title' => 'Limit Fungsi'])
            ->assertOk()->assertJsonPath('title', 'Limit Fungsi')
            ->assertJsonPath('content', 'Limit adalah dasar kalkulus.');

        // Delete
        $this->actingAs($user)->deleteJson("{$base}/{$note['id']}")->assertNoContent();
        $this->actingAs($user)->getJson("{$base}/{$note['id']}")->assertNotFound()
            ->assertJson(['status' => 'error', 'message' => 'Data tidak ditemukan.']);
    }

    public function test_homework_bisa_ditandai_selesai_dan_diurutkan(): void
    {
        $user = User::factory()->create();
        $course = $this->course($user);
        $base = "/api/study-list/{$course->id}/entries";

        $lama = $this->actingAs($user)->postJson($base, ['type' => 'homework', 'title' => 'Tugas A', 'entry_date' => '2026-12-18'])->json();
        $this->actingAs($user)->postJson($base, ['type' => 'homework', 'title' => 'Tugas B', 'entry_date' => '2026-12-25']);

        $this->actingAs($user)->patchJson("{$base}/{$lama['id']}", ['is_done' => true])
            ->assertOk()->assertJsonPath('is_done', true);

        // yang belum selesai tampil duluan
        $this->actingAs($user)->getJson("{$base}?type=homework")
            ->assertJsonPath('0.title', 'Tugas B')
            ->assertJsonPath('1.title', 'Tugas A');
    }

    public function test_validasi_entries(): void
    {
        $user = User::factory()->create();
        $course = $this->course($user);

        $this->actingAs($user)->postJson("/api/study-list/{$course->id}/entries", [
            'type' => 'tugas',
            'entry_date' => 'bukan-tanggal',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'title', 'entry_date']);

        $this->actingAs($user)->getJson("/api/study-list/{$course->id}/entries?type=lain")
            ->assertUnprocessable();
    }

    public function test_tidak_bisa_akses_mata_kuliah_atau_entry_milik_orang_lain(): void
    {
        $budi = User::factory()->create();
        $sari = User::factory()->create();
        $courseSari = $this->course($sari);
        $entrySari = CourseEntry::create([
            'user_id' => $sari->id, 'course_id' => $courseSari->id,
            'type' => 'note', 'title' => 'Rahasia', 'entry_date' => '2026-10-01',
        ]);

        $base = "/api/study-list/{$courseSari->id}/entries";
        $this->actingAs($budi)->getJson($base)->assertNotFound();
        $this->actingAs($budi)->postJson($base, ['type' => 'note', 'title' => 'x', 'entry_date' => '2026-10-01'])->assertNotFound();
        $this->actingAs($budi)->patchJson("{$base}/{$entrySari->id}", ['title' => 'x'])->assertNotFound();
        $this->actingAs($budi)->deleteJson("{$base}/{$entrySari->id}")->assertNotFound();

        // entry milik mata kuliah lain lewat URL mata kuliah sendiri juga 404
        $courseBudi = $this->course($budi, ['code' => 'IF102']);
        $this->actingAs($budi)->getJson("/api/study-list/{$courseBudi->id}/entries/{$entrySari->id}")->assertNotFound();

        $this->assertDatabaseHas('course_entries', ['id' => $entrySari->id, 'title' => 'Rahasia']);
    }

    public function test_info_detail_mata_kuliah_bisa_diubah_dan_show_berisi_semester(): void
    {
        $user = User::factory()->create();
        $course = $this->course($user);

        $this->actingAs($user)->patchJson("/api/study-list/{$course->id}", [
            'location' => 'Ruang A-204',
            'start_date' => '2026-09-01',
            'link' => 'https://lms.example.ac.id/calculus',
            'status' => 'completed',
        ])->assertOk()
            ->assertJsonPath('location', 'Ruang A-204')
            ->assertJsonPath('start_date', '2026-09-01')
            ->assertJsonPath('status', 'completed');

        $this->actingAs($user)->getJson("/api/study-list/{$course->id}")
            ->assertOk()->assertJsonPath('semester.nama', '2026 Ganjil');

        $this->actingAs($user)->patchJson("/api/study-list/{$course->id}", [
            'link' => 'bukan url', 'status' => 'selesai',
        ])->assertUnprocessable()->assertJsonValidationErrors(['link', 'status']);
    }

    public function test_hapus_mata_kuliah_ikut_menghapus_entries(): void
    {
        $user = User::factory()->create();
        $course = $this->course($user);
        $this->actingAs($user)->postJson("/api/study-list/{$course->id}/entries", [
            'type' => 'note', 'title' => 'A', 'entry_date' => '2026-10-01',
        ]);

        $this->actingAs($user)->deleteJson("/api/study-list/{$course->id}")->assertNoContent();
        $this->assertDatabaseCount('course_entries', 0);
    }

    public function test_halaman_detail_bisa_dibuka_pemilik(): void
    {
        $user = User::factory()->create();
        $course = $this->course($user);

        $this->actingAs($user)->get("/study-list/{$course->id}")->assertOk()->assertSee('Back to Study List');

        // user lain tidak bisa membuka halaman detail milik orang lain
        $this->actingAs(User::factory()->create())->get("/study-list/{$course->id}")->assertNotFound();
    }

    public function test_guest_diarahkan_ke_login_saat_buka_halaman_detail(): void
    {
        $course = $this->course(User::factory()->create());

        $this->get("/study-list/{$course->id}")->assertRedirect();
    }
}
