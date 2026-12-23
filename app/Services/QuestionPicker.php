<?php

namespace App\Services;

use App\Models\Question;

class QuestionPicker
{
    /**
     * Tire des questions de la plus facile à la plus difficile.
     * Avec la même graine, le tirage est identique pour tout le monde.
     *
     * @return int[]
     */
    public function pick(string $space, int $count, ?string $seed = null): array
    {
        $seed ??= (string) random_int(1, PHP_INT_MAX);
        $byLevel = Question::where('is_active', true)->where('space', $space)->where('kind', 'quiz')
            ->get(['id', 'difficulty'])
            ->sortBy(fn (Question $q) => hash('sha256', $seed.'-'.$q->id))
            ->groupBy('difficulty');

        $levels = ['debutant', 'confirme', 'expert'];
        $picked = collect();
        foreach ($levels as $i => $level) {
            $quota = intdiv($count * ($i + 1), 3) - intdiv($count * $i, 3);
            $picked = $picked->concat(($byLevel[$level] ?? collect())->take($quota));
        }
        if ($picked->count() < $count) {
            $rest = $byLevel->flatten(1)->whereNotIn('id', $picked->pluck('id'));
            $picked = $picked->concat($rest->take($count - $picked->count()));
        }
        abort_if($picked->isEmpty(), 503, 'Aucune question disponible pour cet espace.');

        return $picked->sortBy(fn (Question $q) => array_search($q->difficulty, $levels, true))->pluck('id')->values()->all();
    }

    /** Questions publiques, dans l'ordre demandé. */
    public function publicList(array $ids): array
    {
        $questions = Question::whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $questions->get($id)?->toPublic())->filter()->values()->all();
    }
}
