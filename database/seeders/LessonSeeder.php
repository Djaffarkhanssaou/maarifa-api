<?php

namespace Database\Seeders;

use App\Models\Lesson;
use Illuminate\Database\Seeder;

/** Importe les fiches livrées avec l'application. Peut être relancé : celles déjà présentes sont gardées. */
class LessonSeeder extends Seeder
{
    public function run(): void
    {
        foreach (json_decode(file_get_contents(database_path('data/lessons.json')), true, flags: JSON_THROW_ON_ERROR) as $item) {
            Lesson::firstOrCreate(['code' => $item['id']], [
                'space' => $item['space'] ?? null, 'theme' => $item['theme'], 'title' => $item['title'], 'body' => $item['body'], 'points' => $item['points'],
            ]);
        }
    }
}
