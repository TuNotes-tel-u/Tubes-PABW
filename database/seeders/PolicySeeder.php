<?php

namespace Database\Seeders;

use App\Models\Policy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PolicySeeder extends Seeder
{
    /**
     * Data contoh dokumen panduan & kebijakan sesuai tampilan admin TuNotes.
     */
    public function run(): void
    {
        $docs = [
            [
                'title' => 'Panduan Komunitas',
                'slug' => 'panduan-komunitas',
                'category' => 'Panduan',
                'version' => 'v1.2',
                'description' => 'Gunakan TuNotes untuk belajar bersama. Hormati karya dan pendapat pengguna lain. Berikan atribusi pada sumber, hindari spam, dan laporkan konten yang melanggar aturan komunitas.',
                'content' => "# Panduan Komunitas\n\nGunakan TuNotes untuk belajar bersama. Hormati karya dan pendapat pengguna lain.\n\n- Berikan atribusi pada sumber.\n- Hindari spam.\n- Laporkan konten yang melanggar aturan komunitas.",
                'status' => 'active',
                'reads_count' => 4218,
                'show_on_first_use' => false,
                'published_at' => '2025-09-01 08:00:00',
                'updated_at' => '2025-11-10 09:00:00',
            ],
            [
                'title' => 'Panduan Upload Catatan',
                'slug' => 'panduan-upload-catatan',
                'category' => 'Panduan',
                'version' => 'v2.0',
                'description' => 'Pastikan catatan mudah dibaca, gunakan judul dan mata kuliah yang sesuai, sertakan sumber rujukan, dan pastikan Anda memiliki hak untuk membagikan file yang diunggah.',
                'content' => "# Panduan Upload Catatan\n\nPastikan catatan mudah dibaca, gunakan judul dan mata kuliah yang sesuai, sertakan sumber rujukan, dan pastikan Anda memiliki hak untuk membagikan file yang diunggah.",
                'status' => 'active',
                'reads_count' => 3092,
                'show_on_first_use' => true,
                'published_at' => '2025-09-01 08:00:00',
                'updated_at' => '2025-11-08 10:00:00',
            ],
            [
                'title' => 'Kebijakan Privasi',
                'slug' => 'kebijakan-privasi',
                'category' => 'Kebijakan',
                'version' => 'v2.1',
                'description' => 'Dokumen ini menjelaskan informasi yang digunakan untuk menjalankan fitur komunitas TuNotes dan pilihan pengguna dalam mengelola profil mereka.',
                'content' => "# Kebijakan Privasi\n\nDokumen ini menjelaskan informasi yang digunakan untuk menjalankan fitur komunitas TuNotes dan pilihan pengguna dalam mengelola profil mereka.",
                'status' => 'active',
                'reads_count' => 5016,
                'show_on_first_use' => false,
                'published_at' => '2025-09-01 08:00:00',
                'updated_at' => '2025-10-01 09:00:00',
            ],
            [
                'title' => 'Penggunaan Fitur AI',
                'slug' => 'penggunaan-fitur-ai',
                'category' => 'Panduan fitur',
                'version' => 'v1.0',
                'description' => 'Gunakan Notes AI sebagai pendamping belajar. Periksa kembali jawaban dan jangan memasukkan informasi pribadi yang sensitif.',
                'content' => "# Penggunaan Fitur AI\n\nGunakan Notes AI sebagai pendamping belajar. Periksa kembali jawaban dan jangan memasukkan informasi pribadi yang sensitif.",
                'status' => 'draft',
                'reads_count' => 1278,
                'show_on_first_use' => true,
                'published_at' => null,
                'updated_at' => '2025-09-20 11:00:00',
            ],
        ];

        foreach ($docs as $doc) {
            $policy = Policy::query()->updateOrCreate(
                ['slug' => $doc['slug']],
                $doc,
            );

            // Pertahankan tanggal pembaruan contoh meskipun updateOrCreate menyentuh updated_at.
            $updatedAt = Carbon::parse($doc['updated_at']);
            $policy->timestamps = false;
            $policy->updated_at = $updatedAt;
            $policy->created_at = $updatedAt;
            $policy->save();
            $policy->timestamps = true;
        }
    }
}
