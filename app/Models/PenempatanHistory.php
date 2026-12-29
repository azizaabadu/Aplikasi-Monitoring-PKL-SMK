<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenempatanHistory extends Model
{
    protected $fillable = [
        'penempatan_id',
        'user_id',
        'aksi',
        'dudi_sebelum_id',
        'dudi_sesudah_id',
        'status_sebelum',
        'status_sesudah',
        'alasan',
    ];

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(Penempatan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dudiSebelum(): BelongsTo
    {
        return $this->belongsTo(Dudi::class, 'dudi_sebelum_id');
    }

    public function dudiSesudah(): BelongsTo
    {
        return $this->belongsTo(Dudi::class, 'dudi_sesudah_id');
    }
}
