<?php

namespace App\Services;

/** Sujets de l'examen « Créer un site web ». Une question déjà posée ne doit pas être retirée du fichier. */
class ExamService
{
    /** Une question de chaque partie, 20 points au total. */
    public const PARTS = ['html', 'css', 'js', 'erreur', 'projet'];

    /** @return array<string, array> */
    private static function bank(): array
    {
        static $bank;

        return $bank ??= array_column(json_decode(file_get_contents(database_path('data/web_exam.json')), true, flags: JSON_THROW_ON_ERROR), null, 'id');
    }

    public static function questions(array $ids): array
    {
        return array_values(array_intersect_key(array_replace(array_flip($ids), self::bank()), array_flip($ids)));
    }

    /** Tire un sujet, en évitant si possible les questions déjà reçues. */
    public static function draw(array $seen = []): array
    {
        return array_map(function (string $part) use ($seen) {
            $ids = array_keys(array_filter(self::bank(), fn (array $q) => $q['part'] === $part));

            return collect(array_diff($ids, $seen) ?: $ids)->random();
        }, self::PARTS);
    }
}
