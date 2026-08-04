<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['user_one_id', 'user_two_id', 'last_message_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function userOne() { return $this->belongsTo(User::class, 'user_one_id'); }
    public function userTwo() { return $this->belongsTo(User::class, 'user_two_id'); }

    public static function between(int $userA, int $userB): Conversation
    {
        $lo = min($userA, $userB);
        $hi = max($userA, $userB);
        return static::firstOrCreate(['user_one_id' => $lo, 'user_two_id' => $hi]);
    }

    public function otherUser(int $myId)
    {
        return $this->user_one_id === $myId ? $this->userTwo : $this->userOne;
    }
}
