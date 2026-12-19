<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Policy extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'active', 'archived'];

    protected $table = 'policies';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'version',
        'description',
        'content',
        'status',
        'reads_count',
        'show_on_first_use',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'reads_count' => 'integer',
        'show_on_first_use' => 'boolean',
        'published_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Slug otomatis dari judul jika belum diisi, dan dijaga tetap unik.
     */
    protected static function booted(): void
    {
        static::creating(function (Policy $policy) {
            if (! $policy->slug) {
                $policy->slug = static::uniqueSlug($policy->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'dokumen';
        $slug = $base;
        $counter = 1;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$counter);
        }

        return $slug;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Admin yang membuat dokumen ini (policies.created_by -> users.id).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
