<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sekolah extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'alamat',
        'kabupaten_kota',
        'telepon',
        'email',
        'logo_path',
        'aktif',
    ];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function gurus(): HasMany
    {
        return $this->hasMany(Guru::class);
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function orangTuas(): HasMany
    {
        return $this->hasMany(OrangTua::class);
    }

    public function jurusan(): HasMany
    {
        return $this->hasMany(Jurusan::class);
    }

    public function periodePkls(): HasMany
    {
        return $this->hasMany(PeriodePkl::class);
    }

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class);
    }

    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function jurnals(): HasMany
    {
        return $this->hasMany(Jurnal::class);
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class);
    }

    public function rubrikPenilaians(): HasMany
    {
        return $this->hasMany(RubrikPenilaian::class);
    }

    public function pilihanMitras(): HasMany
    {
        return $this->hasMany(PilihanMitra::class);
    }

    public function kunjunganMonitorings(): HasMany
    {
        return $this->hasMany(KunjunganMonitoring::class);
    }

    public function pemberitahuan(): HasMany
    {
        return $this->hasMany(Pemberitahuan::class);
    }

    public function sertifikatDudi(): HasMany
    {
        return $this->hasMany(SertifikatDudi::class);
    }

    public function dudiKuotas(): HasMany
    {
        return $this->hasMany(DudiKuota::class);
    }

    public function dudiFeedback(): HasMany
    {
        return $this->hasMany(DudiFeedback::class);
    }

    public function dudiPartnershipRequests(): HasMany
    {
        return $this->hasMany(DudiPartnershipRequest::class);
    }

    public function dudiCancellationRequests(): HasMany
    {
        return $this->hasMany(DudiCancellationRequest::class);
    }

    public function dudiSekolahs(): HasMany
    {
        return $this->hasMany(DudiSekolah::class);
    }
}
