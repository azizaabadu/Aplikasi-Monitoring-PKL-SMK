<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DudiKuota extends Model
{
    use BelongsToSekolah, HasFactory;

    protected $fillable = ['dudi_id', 'periode_pkl_id', 'kuota', 'sekolah_id'];

    protected function casts(): array
    {
        return ['kuota' => 'integer'];
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function periodePkl(): BelongsTo
    {
        return $this->belongsTo(PeriodePkl::class);
    }
}
