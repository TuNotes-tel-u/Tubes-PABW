<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model Profile: mewakili tabel 'profiles' di database untuk data biodata pengguna
class Profile extends Model
{
    /** @use HasFactory<\Database\Factories\ProfileFactory> */
    use HasFactory;

    // Kolom tabel 'profiles' yang boleh diisi melalui form/API
    protected $fillable = [
        'user_id',    // Foreign key penghubung ke pemilik akun di tabel 'users'
        'bio',        // Deskripsi singkat / bio pengguna
        'phone',      // Nomor telepon pengguna
        'address',    // Alamat pengguna
        'avatar',     // Path/URL foto profil (opsional)
        'birth_date', // Tanggal lahir pengguna (opsional)
    ];

    // Otomatis mengubah kolom 'birth_date' menjadi objek tanggal (Carbon) saat diakses
    protected $casts = [
        'birth_date' => 'date',
    ];

    // Relasi kebalikan (One-to-One): setiap 1 profil dimiliki oleh 1 User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
