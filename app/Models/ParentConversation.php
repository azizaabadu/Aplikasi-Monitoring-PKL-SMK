<?php

namespace App\Models;

use Database\Factories\ParentConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ParentConversation extends Model
{
    /** @use HasFactory<ParentConversationFactory> */
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'orang_tua_id',
        'penerima_id',
        'peran_penerima',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function orangTua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'orang_tua_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penerima_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ParentMessage::class)->oldest('created_at')->oldest('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ParentMessage::class)->latestOfMany();
    }
}
