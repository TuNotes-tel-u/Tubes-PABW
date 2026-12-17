<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Notifikasi sistem yang dibuat Admin (Manajemen Notifikasi)
class SystemNotification extends Model
{
    public const TYPES = ['pemeliharaan', 'info', 'akademik'];

    public const TARGETS = [
        'all' => 'Semua pengguna',
        'active' => 'Pengguna aktif',
        'mahasiswa' => 'Mahasiswa',
        'admin' => 'Admin',
    ];

    protected $fillable = ['created_by', 'title', 'message', 'type', 'target', 'scheduled_at'];

    protected $casts = [
        'scheduled_at' => 'datetime', // dikirim ISO 8601 (UTC), browser mengubah ke jam lokal
    ];

    // Status dihitung dari jadwal: belum lewat = terjadwal, sudah lewat = terkirim
    protected $appends = ['status', 'target_label', 'recipients_count'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusAttribute(): string
    {
        return $this->scheduled_at && $this->scheduled_at->isFuture() ? 'terjadwal' : 'terkirim';
    }

    public function getTargetLabelAttribute(): string
    {
        return self::TARGETS[$this->target] ?? $this->target;
    }

    // Jumlah pengguna yang jadi sasaran notifikasi ini
    public function getRecipientsCountAttribute(): int
    {
        return self::recipientsQuery($this->target)->count();
    }

    public static function recipientsQuery(string $target): Builder
    {
        return User::query()
            ->when($target === 'active', fn ($q) => $q->where('status', 'active'))
            ->when($target === 'mahasiswa', fn ($q) => $q->where('role', 'user'))
            ->when($target === 'admin', fn ($q) => $q->whereIn('role', ['admin', 'super_admin']));
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('scheduled_at', '>', now());
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('scheduled_at', '<=', now());
    }
}
