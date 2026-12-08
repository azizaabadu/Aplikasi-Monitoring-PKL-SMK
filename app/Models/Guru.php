<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use BelongsToSekolah;

    protected $fillable = ['user_id', 'nip', 'nama', 'kontak', 'sekolah_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class, 'guru_id');
    }
}
