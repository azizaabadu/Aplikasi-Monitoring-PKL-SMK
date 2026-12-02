<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePkl extends Model
{
    protected $table = 'periode_pkl';

    protected $fillable = [
        'tahun_ajaran',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'buka_pengajuan',
        'maks_pilihan_mitra',
        'batas_hari_logbook_terlambat',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'buka_pengajuan' => 'boolean',
        ];
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(Penempatan::class, 'periode_id');
    }
}
