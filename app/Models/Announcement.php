<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Message affiché sur l'accueil du jeu. */
class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'space', 'ends_on', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'ends_on' => 'date:Y-m-d'];
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_active', true)->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()));
    }
}
