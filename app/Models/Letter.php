<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'template_id',
        'letter_id',
        'title',
        'category',
        'content',
        'structured',
        'form_data',
        'kop_data',
        'tone_style',
        'status',
        'payment_order_id',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'structured' => 'array',
            'form_data' => 'array',
            'kop_data' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateSurat::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
