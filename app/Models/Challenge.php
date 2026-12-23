<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Série commune à tous les joueurs : défi du jour ou tournoi. */
class Challenge extends Model
{
    protected $fillable = ['code', 'type', 'name', 'space', 'question_ids', 'creator_id', 'ends_at'];

    protected function casts(): array
    {
        return ['question_ids' => 'array', 'ends_at' => 'datetime'];
    }

    public function entries(): MorphMany
    {
        return $this->morphMany(Entry::class, 'playable');
    }

    public function isOpen(): bool
    {
        return $this->ends_at === null || $this->ends_at->isFuture();
    }
}
