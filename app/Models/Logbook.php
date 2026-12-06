<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Logbook extends Model
{
    protected $table = 'logbook';

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(Penempatan::class);
    }
}