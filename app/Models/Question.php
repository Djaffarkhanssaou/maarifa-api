<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'text','options','correct_index','explanation','category','difficulty','is_piege','image_url','is_active',
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'is_piege' => 'boolean', 'is_active' => 'boolean'];
    }
}
