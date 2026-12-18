<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocurricularAttachment extends Model
{
    public const MAX_FILES_PER_JOURNAL = 5;
    public const MAX_FILE_SIZE_KB = 5120; // 5 MB

    protected $fillable = [
        'cocurricular_journal_id',
        'uploaded_by',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(CocurricularJournal::class, 'cocurricular_journal_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        if ($this->size_bytes >= 1048576) {
            return round($this->size_bytes / 1048576, 1) . ' MB';
        }

        return max(1, (int) round($this->size_bytes / 1024)) . ' KB';
    }
}
