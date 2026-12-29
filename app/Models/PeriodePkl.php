<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePkl extends Model
{
    use BelongsToSekolah, HasFactory;

    protected $table = 'periode_pkl';

    protected $fillable = [
        'tahun_ajaran',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'nilai_dirilis',
        'buka_pengajuan',
        'maks_pilihan_mitra',
        'batas_hari_logbook_terlambat',
        'batas_hari_tidak_isi',
        'batas_hari_isi_mundur',
        'sekolah_id',
        'nilai_dirilis_at',
        'nilai_dirilis_oleh',
        'presentasi_at',
        'presentasi_lokasi',
        'catatan_presentasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'buka_pengajuan' => 'boolean',
            'nilai_dirilis' => 'boolean',
            'nilai_dirilis_at' => 'datetime',
            'presentasi_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PeriodePkl $periode): void {
            if ($periode->isDirty('nilai_dirilis_at')) {
                $periode->nilai_dirilis = $periode->nilai_dirilis_at !== null;

                if ($periode->nilai_dirilis_at === null) {
                    $periode->nilai_dirilis_oleh = null;
                }

                return;
            }

            if (! $periode->isDirty('nilai_dirilis')) {
                return;
            }

            if ($periode->nilai_dirilis) {
                $periode->nilai_dirilis_at ??= now();
            } else {
                $periode->nilai_dirilis_at = null;
                $periode->nilai_dirilis_oleh = null;
            }
        });
    }

    public function penempatan(): HasMany
    {
        return $this->penempatans();
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class, 'periode_pkl_id');
    }

    public function kuotas(): HasMany
    {
        return $this->hasMany(DudiKuota::class, 'periode_pkl_id');
    }

    public function pilihanMitras(): HasMany
    {
        return $this->hasMany(PilihanMitra::class, 'periode_pkl_id');
    }
}
