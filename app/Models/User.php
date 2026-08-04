<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'name','username','email','password','role','avatar_url','frame','title','country',
        'level','xp','xp_max','coins','victories','duels_played','duels_won',
        'max_serie','current_serie','questions_answered','correct_answers',
        'current_streak','max_streak','last_streak_date','badges','suspended',
    ];

    protected $hidden = ['password','remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'badges' => 'array', 'suspended' => 'boolean'];
    }
}
