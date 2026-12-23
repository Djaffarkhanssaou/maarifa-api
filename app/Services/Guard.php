<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Protection des comptes : mots de passe et tentatives de connexion. */
class Guard
{
    private const ATTEMPTS = 5;

    private const PAUSE = 900; // secondes

    private const COMMON = [
        '12345678', '123456789', '1234567890', '87654321', 'azertyui', 'azertyuiop', 'azerty12', 'azerty123', 'qwertyui',
        'qwertyuiop', 'qwerty123', 'password', 'password1', 'password12', 'password123', 'motdepasse', 'motdepasse1', 'motdepasse123',
        'maarifa1', 'maarifa12', 'maarifa123', 'iloveyou', 'jetaime1', 'abcdefgh', 'abcd1234', 'comores1', 'comores123',
    ];

    /** Chez Render, tous les joueurs arrivent par les mêmes relais : Cloudflare donne leur vraie adresse. */
    public static function ip(Request $request): ?string
    {
        return (config('app.on_render') ? $request->header('CF-Connecting-IP') : null) ?? $request->ip();
    }

    /** Règles d'un nouveau mot de passe. L'équipe d'administration doit en choisir un plus long. */
    public static function passwordRules(string $username, bool $staff = false): array
    {
        return ['required', 'string', $staff ? 'min:12' : 'min:8', 'max:72', function (string $attribute, mixed $value, Closure $fail) use ($username) {
            $password = mb_strtolower((string) $value);
            if (in_array($password, self::COMMON, true) || count(array_unique(mb_str_split($password))) < 4
                || ($username !== '' && str_contains($password, mb_strtolower($username)) && mb_strlen($password) < mb_strlen($username) + 4)) {
                $fail('Ce mot de passe est trop facile à deviner. Choisis-en un autre.');
            }
        }];
    }

    /** Mot de passe provisoire, donné par un administrateur. */
    public static function temporaryPassword(bool $staff = false): string
    {
        return Str::password($staff ? 14 : 10, symbols: false);
    }

    /** Vérifie un mot de passe. Après cinq erreurs, ce compte est bloqué quinze minutes pour cette adresse. */
    public static function check(Request $request, ?User $user, string $password, string $login): bool
    {
        $key = 'password|'.sha1($user ? "#$user->id" : mb_strtolower($login)).'|'.self::ip($request);
        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            abort(429, "Trop d'erreurs de mot de passe. Réessaie dans $minutes minute".($minutes > 1 ? 's' : '').'.');
        }
        // Un pseudo inconnu prend le même temps qu'un mauvais mot de passe.
        static $decoy;
        $valid = Hash::check($password, $user->password ?? ($decoy ??= Hash::make('aucun compte')));
        if ($user && $valid) {
            RateLimiter::clear($key);

            return true;
        }
        RateLimiter::hit($key, self::PAUSE);

        return false;
    }
}
