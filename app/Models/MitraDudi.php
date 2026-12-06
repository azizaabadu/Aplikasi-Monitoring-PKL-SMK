<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MitraDudi extends Model
{
    protected $table = 'mitra_dudis';

    protected $fillable = [
        'nama',
        'alamat',
        'bidang_usaha',
        'kontak',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    } 

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class, 'mitra_dudi_id');
    }
}