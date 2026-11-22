<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reading extends Model
{
    /**
     * Progress ditentukan otomatis oleh Status Belajar, sehingga pengguna
     * tidak perlu (dan tidak bisa) mengaturnya secara manual.
     */
    public const STATUS_PROGRESS = [
        'unread' => 0,
        'belum dibaca' => 0,
        'not started' => 0,
        'todo' => 0,
        'in progress' => 50,
        'sedang dipelajari' => 50,
        'learning' => 50,
        'reading' => 50,
        'completed' => 100,
        'selesai' => 100,
        'done' => 100,
    ];

    protected $fillable = [
        'user_id',
        'note_title',
        'status',
        'progress',
        'target_date',
    ];

    /**
     * Audit otomatis: progress selalu mengikuti status belajar.
     * Contoh: "Sedang Dipelajari" => 50%, "Selesai" => 100%.
     */
    public static function progressForStatus(?string $status): int
    {
        $key = strtolower(trim((string) $status));

        return self::STATUS_PROGRESS[$key] ?? 0;
    }

    // Pemilik reading diisi otomatis, dan progress dihitung dari status
    protected static function booted(): void
    {
        static::creating(function (Reading $reading) {
            if (!$reading->user_id && auth()->check()) {
                $reading->user_id = auth()->id();
            }
        });

        static::saving(function (Reading $reading) {
            $reading->progress = self::progressForStatus($reading->status);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
