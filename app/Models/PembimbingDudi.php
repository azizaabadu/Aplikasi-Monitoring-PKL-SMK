<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembimbingDudi extends Model
{
    protected $table = 'dudis';

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(Penempatan::class, 'dudi_id');
    }
}