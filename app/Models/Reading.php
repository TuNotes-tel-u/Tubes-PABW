<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reading extends Model
{
    protected $fillable = [
        'user_id',
        'note_title',
        'status',
        'progress',
        'target_date',
    ];

    // Pemilik reading; diisi otomatis saat dibuat oleh user yang login
    protected static function booted(): void
    {
        static::creating(function (Reading $reading) {
            if (!$reading->user_id && auth()->check()) {
                $reading->user_id = auth()->id();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
