<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Repère les mots interdits dans un pseudo ou un nom de tournoi, même déguisés (« m3rde », « m.e.r.d.e »). */
class NameFilter
{
    public static function refuses(string $name): bool
    {
        $plain = strtr(Str::lower(Str::ascii($name)), ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's']);
        // On compare le début de chaque mot : « Monique » ou « député » ne doivent pas être refusés.
        $parts = [...preg_split('/[^a-z]+/', $plain, flags: PREG_SPLIT_NO_EMPTY), preg_replace('/[^a-z]+/', '', $plain)];
        foreach (config('maarifa.banned_words') as $word) {
            $word = preg_replace('/[^a-z]+/', '', Str::lower(Str::ascii($word)));
            if ($word !== '' && array_filter($parts, fn (string $part) => str_starts_with($part, $word))) {
                return true;
            }
        }

        return false;
    }

    /** Règle de validation. */
    public static function rule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (is_string($value) && self::refuses($value)) {
                $fail("Ce nom n'est pas autorisé. Choisis-en un autre.");
            }
        };
    }
}
