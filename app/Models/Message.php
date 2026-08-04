<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'sender_id', 'body', 'type', 'meta', 'is_read'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'is_read' => 'boolean'];
    }

    public function sender() { return $this->belongsTo(User::class, 'sender_id'); }
}
