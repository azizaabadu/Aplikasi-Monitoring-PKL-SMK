<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RubrikPenilaian extends Model
{
    use BelongsToSekolah;

    public const COMPONENTS = [
        'nilai_teknis' => 'Nilai teknis',
        'nilai_non_teknis' => 'Nilai nonteknis',
    ];

    protected $fillable = [
        'sekolah_id',
        'komponen',
        'nilai_min',
        'nilai_max',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'nilai_min' => 'integer',
            'nilai_max' => 'integer',
        ];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }
}
