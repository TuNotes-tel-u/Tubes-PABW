<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model Reading: mewakili tabel 'readings' di database untuk papan Kanban Notes Read (/notes)
class Reading extends Model
{
    /** @use HasFactory<\Database\Factories\ReadingFactory> */
    use HasFactory;

    // Kolom tabel 'readings' yang boleh diisi melalui form/API
    protected $fillable = [
        'user_id',     // Foreign key pemilik catatan bacaan di tabel 'users'
        'title',       // Judul materi/catatan yang dibaca
        'author',      // Penulis atau sumber catatan
        'description', // Deskripsi catatan (opsional)
        'status',      // Kolom papan Kanban: 'to_read', 'reading', atau 'completed'
        'rating',      // Penilaian catatan (opsional)
        'started_at',  // Tanggal mulai membaca
        'finished_at', // Tanggal target selesai membaca
    ];

    // Otomatis mengonversi kolom tanggal menjadi tipe date
    protected $casts = [
        'started_at' => 'date',
        'finished_at' => 'date',
    ];

    // Relasi Many-to-One: setiap item bacaan dimiliki oleh 1 User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
