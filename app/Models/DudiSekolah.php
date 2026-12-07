<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DudiSekolah extends Model
{
    protected $table = 'dudi_sekolah';

    protected $fillable = [
        'sekolah_id',
        'dudi_id',
        'status',
        'tanggal',
        'dibuat_oleh',
        'nomor_mou',
        'status_mou',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'dibuat_oleh');
    }
}
