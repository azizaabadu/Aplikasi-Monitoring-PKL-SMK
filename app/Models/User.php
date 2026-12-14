<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\TenantContext;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'peran', 'aktif', 'sekolah_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLES = [
        'admin' => 'Admin',
        'siswa' => 'Siswa',
        'orang_tua' => 'Orang Tua',
        'guru' => 'Guru Pembimbing',
        'pembimbing_dudi' => 'DUDI',
        'kepala_sekolah' => 'Kepala Sekolah',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function scopeDiSekolah(Builder $query): Builder
    {
        $sekolahId = app(TenantContext::class)->sekolahId();

        if ($sekolahId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($query->getModel()->qualifyColumn('sekolah_id'), $sekolahId);
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    public function dudi(): HasOne
    {
        return $this->hasOne(Dudi::class);
    }

    public function dudiProfiles(): BelongsToMany
    {
        return $this->belongsToMany(Dudi::class)->withTimestamps();
    }

    public function orangTua(): HasMany
    {
        return $this->hasMany(OrangTua::class);
    }
}
