<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password_hash',
        'role',
        'status',
        'avatar_url',
        'notes_count',
        'last_active_at',
        'guide_intro_seen_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'guide_intro_seen_at' => 'datetime',
    ];

    /**
     * Memetakan kolom autentikasi password ke password_hash
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Admin dan Super Admin memakai halaman admin, bukan halaman Home User.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    /**
     * Dokumen panduan & kebijakan yang dibuat user ini.
     */
    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class, 'created_by');
    }

    /**
     * Dipakai fitur Badge & Reward (modul Afifa): true untuk admin / super_admin.
     */
    public function getIsAdminAttribute(): bool
    {
        return $this->isAdmin();
    }

    // Relasi One-to-One: 1 User memiliki 1 data Profil (modul Afifa)
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    // Relasi One-to-Many: catatan bacaan (Notes Read) milik user
    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }
}
