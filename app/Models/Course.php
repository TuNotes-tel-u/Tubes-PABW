<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Mata kuliah (tabel courses). Dipakai notes (course_id) dan Study List.
class Course extends Model
{
    protected $fillable = [
        'user_id', 'semester_id', 'code', 'name', 'lecturer_name', 'sks',
        'location', 'start_date', 'link', 'status',
    ];

    protected $casts = [
        'sks' => 'integer',
        'start_date' => 'date:Y-m-d',
    ];

    // Pemilik mata kuliah (Study List bersifat privat)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    // Catatan yang terhubung ke mata kuliah ini (notes.course_id)
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    // Isi detail mata kuliah (tab Notes dan Homework)
    public function entries(): HasMany
    {
        return $this->hasMany(CourseEntry::class);
    }
}
