<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penempatan extends Model
{
    use BelongsToSekolah, HasFactory;

    protected $table = 'penempatans';

    protected $fillable = [
        'siswa_id',
        'periode_pkl_id',
        'dudi_id',
        'hari_kerja',
        'jam_masuk',
        'jam_pulang',
        'catatan_kerja',
        'ditetapkan_oleh',
        'status',
        'disetujui_pada',
        'dudi_dikonfirmasi_pada',
        'catatan_penolakan',
        'alasan_perubahan',
        'sekolah_id',
        'nilai_terkunci_at',
        'nilai_terkunci_oleh',
        'bab1_started_at',
    ];

    protected $casts = [
        'disetujui_pada' => 'datetime',
        'dudi_dikonfirmasi_pada' => 'datetime',
        'hari_kerja' => 'array',
        'nilai_terkunci_at' => 'datetime',
        'bab1_started_at' => 'datetime',
    ];

    // Relasi Eloquent
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function penetap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePkl::class, 'periode_pkl_id');
    }

    public function periodePkl(): BelongsTo
    {
        return $this->belongsTo(PeriodePkl::class, 'periode_pkl_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function jurnal(): HasMany
    {
        return $this->hasMany(Jurnal::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(DudiFeedback::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PenempatanHistory::class);
    }
}
