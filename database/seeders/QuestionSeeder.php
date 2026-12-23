<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

/**
 * Importe database/data/questions.json (même fichier que dans l'application).
 * Peut être relancé : seules les questions absentes sont ajoutées, celles modifiées dans l'administration sont gardées.
 */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [1 => 'debutant', 2 => 'confirme', 3 => 'expert'];
        $items = json_decode(file_get_contents(database_path('data/questions.json')), true, flags: JSON_THROW_ON_ERROR);

        $known = Question::whereNotNull('code')->pluck('id', 'code');
        foreach ($items as $item) {
            if (isset($known[$item['id']])) {
                continue;
            }
            Question::create([
                'code' => $item['id'],
                'kind' => $item['kind'], 'space' => $item['space'], 'category' => $item['category'],
                'difficulty' => $levels[$item['level']], 'text' => $item['text'], 'hints' => $item['hints'] ?? null,
                'options' => $item['options'], 'correct_index' => 0, 'explanation' => $item['explanation'],
            ]);
        }
    }
}
