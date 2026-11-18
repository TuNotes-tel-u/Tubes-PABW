<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        // Study List privat: data contoh diberikan ke user pertama.
        $userId = DB::table('users')->orderBy('id')->value('id');

        if (! $userId) {
            $this->command?->warn('Tabel users masih kosong. Buat user dulu, lalu jalankan ulang seeder ini.');
            return;
        }

        // pakai semester pertama milik user tersebut
        $semesterId = DB::table('semesters')->where('user_id', $userId)->value('id');

        if (! $semesterId) {
            $this->command?->warn('Tabel semesters masih kosong. Isi dulu, lalu jalankan ulang seeder ini.');
            return;
        }

        $data = [
            ['code' => 'IF101', 'name' => 'Pengembangan Aplikasi Web', 'sks' => 3],
            ['code' => 'IF102', 'name' => 'Basis Data', 'sks' => 3],
            ['code' => 'IF103', 'name' => 'Pemrograman Perangkat Bergerak', 'sks' => 3],
            ['code' => 'IF104', 'name' => 'Pemrograman Berorientasi Objek', 'sks' => 2],
        ];

        foreach ($data as $row) {
            // firstOrCreate supaya seeder aman dijalankan lebih dari sekali
            Course::firstOrCreate(
                ['user_id' => $userId, 'code' => $row['code']],
                $row + ['semester_id' => $semesterId, 'user_id' => $userId]
            );
        }
    }
}
