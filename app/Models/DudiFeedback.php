<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Database\Factories\DudiFeedbackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DudiFeedback extends Model
{
    /** @use HasFactory<DudiFeedbackFactory> */
    use BelongsToSekolah, HasFactory;

    protected $fillable = [
        'dudi_id',
        'sekolah_id',
        'penempatan_id',
        'siswa_id',
        'ditulis_oleh',
        'kategori',
        'tingkat',
        'judul',
        'deskripsi',
        'status',
        'catatan_tindak_lanjut',
        'ditindaklanjuti_oleh',
    ];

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

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(Penempatan::class);
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditulis_oleh');
    }

    public function penindaklanjut(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditindaklanjuti_oleh');
    }
}
