<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class SignoffLog extends Model
{
    use HasFactory;

    public const ACTION_SIGN = 'sign';
    public const ACTION_CROSS_CHECK = 'cross_check';
    public const ACTION_REQUEST_CORRECTION = 'request_correction';
    public const ACTION_RESIGN = 'resign';
    public const ACTION_VALIDATE = 'validate';
    public const ACTION_RETURN = 'return';
    public const ACTION_SIGN_ON_BEHALF = 'sign_on_behalf';

    public $timestamps = false;

    public const UPDATED_AT = null;

    protected $fillable = [
        'document_type',
        'document_id',
        'user_id',
        'name_snapshot',
        'role',
        'action',
        'content_hash',
        'ip_address',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SignoffLog $log): void {
            if ($log->created_at === null) {
                $log->created_at = now();
            }
        });

        static::updating(function (): void {
            throw new LogicException('signoff_logs bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('signoff_logs bersifat append-only dan tidak dapat dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function document(): MorphTo
    {
        return $this->morphTo('document', 'document_type', 'document_id');
    }
}
