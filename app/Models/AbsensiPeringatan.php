<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiPeringatan extends Model
{
    protected $fillable = [
        'user_id',
        'siswa_id',
        'penempatan_id',
        'tanggal',
        'jenis',
        'tingkat',
        'judul',
        'pesan',
        'read_at',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(Penempatan::class);
    }
}
