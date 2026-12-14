<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Database\Factories\KunjunganMonitoringFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunjunganMonitoring extends Model
{
    /** @use HasFactory<KunjunganMonitoringFactory> */
    use BelongsToSekolah, HasFactory;

    protected $fillable = [
        'sekolah_id',
        'guru_id',
        'siswa_id',
        'dudi_id',
        'tanggal',
        'kondisi_siswa',
        'kondisi_tempat',
        'tindak_lanjut',
        'internal',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'internal' => 'boolean',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }
}
