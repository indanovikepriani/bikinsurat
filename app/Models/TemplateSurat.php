<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TemplateSurat extends Model
{
    use HasFactory;

    protected $table = 'templates_surat';

    protected $fillable = [
        'nama_surat',
        'kategori',
        'deskripsi',
        'icon',
        'prompt_ai',
        'form_schema',
        'is_popular',
        'is_pinned',
        'sort_order',
    ];

    public function getSlugAttribute(): string
    {
        return Str::slug((string) $this->nama_surat);
    }

    protected function casts(): array
    {
        return [
            'form_schema' => 'array',
            'is_popular' => 'boolean',
            'is_pinned' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function resolvedFormSchema(): array
    {
        $schema = $this->form_schema;
        if (is_array($schema) && isset($schema['fields']) && is_array($schema['fields'])) {
            return $schema;
        }

        return [
            'fields' => [
                ['name' => 'nama_pengirim', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
                ['name' => 'tujuan', 'label' => 'Ditujukan Kepada', 'type' => 'text', 'required' => true],
                ['name' => 'kota', 'label' => 'Kota', 'type' => 'text', 'required' => true],
                ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'required' => true],
                ['name' => 'keperluan', 'label' => 'Keperluan', 'type' => 'textarea', 'required' => true],
            ],
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->orderBy('nama_surat');
    }
}
