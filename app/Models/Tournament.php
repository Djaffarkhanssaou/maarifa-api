<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Tournament extends Model {
    protected $fillable = ['name','description','type','ends_at','is_active'];
    protected function casts(): array { return ['ends_at'=>'datetime','is_active'=>'boolean']; }
    public function participants() { return $this->hasMany(TournamentParticipant::class); }
}
