<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Model Badge: mewakili tabel 'badges' di database untuk fitur Manajemen Badge & Reward Admin
class Badge extends Model
{
    use HasFactory;

    // Daftar kolom yang diizinkan untuk diisi secara massal (Badge::create / $badge->update)
    protected $fillable = [
        'name',             // Nama badge (cth: Kontributor Aktif)
        'description',      // Syarat perolehan badge
        'icon',             // Class ikon FontAwesome (bintang, mahkota, jam, medali)
        'points',           // Poin penghargaan badge
        'status',           // Status badge ('aktif' atau 'arsip')
        'recipients_count', // Jumlah pengguna yang sudah menerima badge ini
    ];
}
