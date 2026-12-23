<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    // Le rôle, les pièces et l'XP ne sont jamais assignables en masse.
    /** La session du jeu ne donne pas accès à l'administration. */
    public const APP_SESSION = 'maarifa-app';

    public const ADMIN_SESSION = 'maarifa-admin';

    protected $fillable = ['name', 'username', 'email', 'password', 'avatar_url', 'space', 'country', 'online_play'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'badges' => 'array', 'inventory' => 'array',
            'suspended' => 'boolean', 'online_play' => 'boolean', 'last_streak_date' => 'date:Y-m-d',
        ];
    }

    /** Il faut 300 × niveau XP pour passer au niveau suivant. */
    public static function levelForXp(int $xp): int
    {
        return (int) floor((1 + sqrt(1 + 4 * $xp / 150)) / 2);
    }

    public function toProfile(): array
    {
        return [
            'id' => $this->id, 'username' => $this->username, 'avatar' => $this->avatar_url ?? 'paw',
            'space' => $this->space, 'role' => $this->role, 'xp' => $this->xp, 'level' => $this->level,
            'coins' => $this->coins, 'victories' => $this->victories, 'duels' => $this->duels_played,
            'max_serie' => $this->max_serie, 'questions_answered' => $this->questions_answered,
            'correct_answers' => $this->correct_answers, 'streak' => $this->current_streak,
            'max_streak' => $this->max_streak, 'millions' => $this->millions,
            'badges' => $this->badges ?? [], 'inventory' => $this->inventory ?? [], 'online_play' => $this->online_play,
        ];
    }

    /** Joueurs que ce compte a signalés : il ne les voit plus. */
    public function hiddenPlayers(): array
    {
        return PlayerReport::where('reporter_id', $this->id)->pluck('player_id')->all();
    }

    public function isStaff(): bool
    {
        return array_key_exists($this->role, config('maarifa.roles'));
    }

    public function may(string $permission): bool
    {
        return (bool) array_intersect(['*', $permission], config("maarifa.roles.$this->role", []));
    }

    /** Refuse l'accès à un espace qui n'est pas celui du compte. */
    public function ensureSpace(string $space): void
    {
        abort_if($space !== $this->space, 403, "Ton compte est réservé à l'espace ".ucfirst($this->space).'.');
    }
}
