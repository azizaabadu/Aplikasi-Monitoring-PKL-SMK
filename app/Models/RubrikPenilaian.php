<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RubrikPenilaian extends Model
{
    public const COMPONENTS = [
        'nilai_teknis' => 'Nilai teknis',
        'nilai_non_teknis' => 'Nilai nonteknis',
    ];

    protected $fillable = [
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
}
