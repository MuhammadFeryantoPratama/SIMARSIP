<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataArsip extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'document_path',
        'archive_date',
        'original_name',
        'category_id',
        'status',
    ];

    protected $appends = [
        'document_name',
    ];

    protected function casts(): array
    {
        return ['archive_date' => 'date'];
    }

    public function getNumberAttribute(): string
    {
        return sprintf('ARS-%03d', $this->id);
    }

    protected static function booted(): void
    {
        static::created(function (DataArsip $archive): void {
            ArchiveActivity::record($archive, 'Tambah arsip');
        });

        static::updated(function (DataArsip $archive): void {
            ArchiveActivity::record($archive, 'Edit arsip');
        });

        static::deleted(function (DataArsip $archive): void {
            ArchiveActivity::record($archive, 'Hapus arsip');
        });
    }

    public function getDocumentNameAttribute(): string
    {
        return $this->title ?: ($this->original_name ?: basename((string) $this->document_path));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
