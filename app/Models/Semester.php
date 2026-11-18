<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Semester (tabel semesters). Satu semester punya banyak mata kuliah.
// Semester bersifat privat: hanya terlihat oleh pemiliknya.
class Semester extends Model
{
    protected $fillable = ['user_id', 'nama'];

    // Pemilik semester (Study List bersifat privat)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
