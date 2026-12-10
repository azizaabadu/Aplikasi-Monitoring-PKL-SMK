<?php

namespace App\Models;

use Database\Factories\ParentMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentMessage extends Model
{
    /** @use HasFactory<ParentMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'parent_conversation_id',
        'pengirim_id',
        'isi',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ParentConversation::class, 'parent_conversation_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }
}
