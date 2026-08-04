<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Notification extends Model {
    protected $fillable = ['user_id','type','title','body','is_read','meta'];
    protected function casts(): array { return ['is_read'=>'boolean','meta'=>'array']; }
}
