<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Isi halaman Detail Study List: catatan (note) dan tugas (homework) per mata kuliah
class CourseEntry extends Model
{
    public const TYPES = ['note', 'homework'];

    protected $fillable = ['user_id', 'course_id', 'type', 'title', 'content', 'entry_date', 'is_done'];

    // Nilai awal supaya response create langsung berisi is_done = false
    protected $attributes = [
        'is_done' => false,
    ];

    protected $casts = [
        'entry_date' => 'date:Y-m-d',
        'is_done' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
