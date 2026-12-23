<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Fiche du mode apprentissage. */
class Lesson extends Model
{
    protected $fillable = ['code', 'space', 'theme', 'title', 'body', 'points', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['points' => 'array', 'is_active' => 'boolean'];
    }
}
