<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dudi extends Model
{
    use HasFactory;

    protected $hidden = ['user_id', 'dibuat_oleh_sekolah_id', 'user', 'users'];

    protected $fillable = [
        'user_id',
        'nama_dudi',
        'bidang_usaha',
        'alamat',
        'pimpinan',
        'kontak',
        'jurusan',
        'kuota',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'kuota' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function scopeAvailableForPlacement(Builder $query): Builder
    {
        return $query
            ->where('aktif', true)
            ->whereDoesntHave('cancellationRequests', fn (Builder $requestQuery) => $requestQuery->where('status', 'menunggu'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dibuatOlehSekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'dibuat_oleh_sekolah_id');
    }

    public function kemitraanSekolah(): HasMany
    {
        return $this->hasMany(DudiSekolah::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class, 'dudi_id');
    }

    public function kuotas(): HasMany
    {
        return $this->hasMany(DudiKuota::class);
    }

    public function pilihanMitras(): HasMany
    {
        return $this->hasMany(PilihanMitra::class);
    }

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(DudiFeedback::class);
    }

    public function sertifikatDudi(): HasMany
    {
        return $this->hasMany(SertifikatDudi::class);
    }

    public function profileHistories(): HasMany
    {
        return $this->hasMany(DudiProfileHistory::class);
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(DudiCancellationRequest::class);
    }

    public function partnershipRequests(): HasMany
    {
        return $this->hasMany(DudiPartnershipRequest::class);
    }

    public function latestCancellationRequest(): HasOne
    {
        return $this->hasOne(DudiCancellationRequest::class)->latestOfMany();
    }

    public function latestPartnershipRequest(): HasOne
    {
        return $this->hasOne(DudiPartnershipRequest::class)->latestOfMany();
    }
}
