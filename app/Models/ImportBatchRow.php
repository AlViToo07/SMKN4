<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchRow extends Model
{
    use HasFactory;

    public const STATUS_VALID = 'valid';
    public const STATUS_ERROR = 'error';

    protected $fillable = [
        'import_batch_id',
        'row_no',
        'payload',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'row_no' => 'integer',
            'payload' => 'array',
        ];
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
