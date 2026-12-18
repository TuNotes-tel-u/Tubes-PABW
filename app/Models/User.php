<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

// Kolom yang boleh diisi saat registrasi/seeding user (termasuk hak akses 'is_admin')
#[Fillable(['name', 'email', 'password', 'is_admin'])]
// Kolom rahasia yang disembunyikan saat data User dikirim sebagai response JSON API
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    // HasApiTokens mengaktifkan autentikasi Laravel Sanctum untuk request API
    use HasApiTokens, HasFactory, Notifiable;

    // Casting tipe data otomatis: password otomatis di-hash, dan is_admin dibaca sebagai true/false
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    // Relasi One-to-Many: 1 User bisa memiliki banyak catatan bacaan (Notes Read)
    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    // Relasi One-to-One: 1 User memiliki 1 data Profil
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }
}
