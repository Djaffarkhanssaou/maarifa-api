<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Réglages modifiables dans l'administration. Ils remplacent les valeurs de config/maarifa.php. */
class GameSettings
{
    public const KEYS = [
        'contact_email', 'disabled_games', 'seconds', 'seconds_per_question', 'xp_per_correct', 'xp_perfect_bonus',
        'coins_per_correct', 'duel_win_xp', 'duel_win_coins', 'shop', 'banned_words',
    ];

    public static function defaults(): array
    {
        return array_intersect_key(require config_path('maarifa.php'), array_flip(self::KEYS));
    }

    public static function load(): void
    {
        $saved = DB::table('settings')->pluck('value', 'key')->map(fn (string $json) => json_decode($json, true))->all();
        foreach (array_intersect_key($saved, array_flip(self::KEYS)) + self::defaults() as $key => $value) {
            config(["maarifa.$key" => $value]);
        }
    }

    public static function current(): array
    {
        return array_intersect_key(config('maarifa'), array_flip(self::KEYS));
    }

    public static function save(array $values): void
    {
        $defaults = self::defaults();
        foreach ($values as $key => $value) {
            if ($value == $defaults[$key]) {
                DB::table('settings')->where('key', $key)->delete();
            } else {
                DB::table('settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
            }
        }
        self::load();
    }

    public static function ensureEnabled(string $game): void
    {
        abort_if(in_array($game, config('maarifa.disabled_games'), true), 403, 'Ce jeu est en pause pour le moment.');
    }
}
