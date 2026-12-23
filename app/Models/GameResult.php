<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameResult extends Model
{
    protected $fillable = ['user_id', 'score', 'total', 'mode', 'space', 'serie', 'duration', 'xp_gained'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
