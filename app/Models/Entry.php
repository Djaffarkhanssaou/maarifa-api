<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Participation d'un joueur à un duel ou à un défi. */
class Entry extends Model
{
    protected $guarded = [];

    protected $attributes = ['points' => 0, 'correct' => 0, 'answered' => 0, 'time_ms' => 0, 'done' => false];

    protected function casts(): array
    {
        return ['done' => 'boolean', 'last_ms' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toPublic(int $viewerId): array
    {
        return [
            'username' => $this->user->username, 'avatar' => $this->user->avatar_url ?? 'paw', 'level' => $this->user->level,
            'points' => $this->points, 'correct' => $this->correct, 'answered' => $this->answered,
            'time_ms' => $this->time_ms, 'done' => $this->done, 'me' => $this->user_id === $viewerId,
        ];
    }
}
