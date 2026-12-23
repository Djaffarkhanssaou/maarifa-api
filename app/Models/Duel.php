<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Duel extends Model
{
    protected $fillable = ['code', 'variant', 'space', 'is_public', 'status', 'question_ids', 'started_ms', 'winner_id'];

    protected function casts(): array
    {
        return ['question_ids' => 'array', 'is_public' => 'boolean', 'started_ms' => 'integer'];
    }

    public function entries(): MorphMany
    {
        return $this->morphMany(Entry::class, 'playable');
    }
}
