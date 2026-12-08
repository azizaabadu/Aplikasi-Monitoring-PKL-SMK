<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SertifikatDudi extends Model
{
    use BelongsToSekolah;

    protected $table = 'sertifikat_dudi';

    protected $fillable = [
        'sekolah_id',
        'siswa_id',
        'dudi_id',
        'uploaded_by',
        'nomor',
        'tanggal_terbit',
        'halaman_depan',
        'halaman_belakang',
        'catatan',
    ];

    protected function casts(): array
    {
        return ['tanggal_terbit' => 'date'];
    }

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

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
