<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pemberitahuan extends Model
{
    use BelongsToSekolah;

    protected $table = 'pemberitahuan';

    protected $fillable = [
        'sekolah_id',
        'created_by',
        'judul',
        'isi',
        'tanggal_kegiatan',
        'lokasi',
        'target_peran',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function scopeTerbit(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
