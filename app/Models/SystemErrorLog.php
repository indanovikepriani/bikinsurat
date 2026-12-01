<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemErrorLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'level',
        'message',
        'source',
        'context',
        'resolved',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'resolved' => 'boolean',
        ];
    }

    public static function record(string $level, string $message, ?string $source = null, array $context = []): void
    {
        try {
            static::create([
                'level' => $level,
                'message' => mb_substr($message, 0, 2000),
                'source' => $source,
                'context' => $context ?: null,
            ]);
        } catch (\Throwable $error) {
            logger()->error('Gagal menulis system error log.', [
                'message' => $message,
                'source' => $source,
                'error' => $error->getMessage(),
            ]);
        }
    }
}
