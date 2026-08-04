<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameResult extends Model
{
    protected $fillable = ['user_id','score','total','mode','serie','duration','xp_gained'];
}
