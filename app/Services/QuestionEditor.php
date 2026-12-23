<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Règles communes au formulaire et à l'import. */
class QuestionEditor
{
    public function validate(array $input): array
    {
        $kind = $input['kind'] ??= 'quiz';
        if ($kind === 'word' && is_string($input['options'][0] ?? null)) {
            $input['options'] = [strtoupper(Str::ascii(trim($input['options'][0])))]; // la grille n'a pas d'accents
        }
        $size = ['truefalse' => 2, 'word' => 1][$kind] ?? 4;

        return Validator::make($input, [
            'kind' => ['required', Rule::in(array_keys(config('maarifa.min_questions')))],
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
            'category' => ['required', Rule::in(config('maarifa.categories'))],
            'difficulty' => ['required', Rule::in(['debutant', 'confirme', 'expert'])],
            'text' => ['required', 'string', 'max:200'],
            'options' => ['required', 'array', 'list', "size:$size"],
            'options.*' => ['required', 'string', 'max:80', 'distinct', ...match ($kind) {
                'truefalse' => [Rule::in(['Vrai', 'Faux'])],
                'word' => ['regex:/^[A-Z]{3,14}$/'],
                default => [],
            }],
            'correct_index' => ['required', 'integer', 'min:0', 'max:'.($size - 1)],
            'hints' => [Rule::requiredIf(in_array($kind, ['whoami', 'word'], true)), 'nullable', 'array', 'list', 'max:3'],
            'hints.*' => ['required', 'string', 'max:120'],
            'explanation' => ['nullable', 'string', 'max:300'],
            'is_active' => ['required', 'boolean'],
        ], [
            'kind.in' => 'Type de question inconnu.',
            'space.*' => 'Espace inconnu : Kids, Junior ou Expert.',
            'category.*' => 'Thème inconnu.',
            'difficulty.*' => 'Niveau inconnu : Facile, Moyen ou Difficile.',
            'options.*.in' => 'La réponse doit être Vrai ou Faux.',
            'options.*.regex' => 'Le mot doit compter 3 à 14 lettres, sans espace ni tiret.',
            'options.*.distinct' => 'Les réponses doivent être différentes.',
            'options.*.required' => 'Remplis toutes les réponses.',
            'options.*.max' => 'Une réponse dépasse 80 caractères.',
            'options.size' => 'Le nombre de réponses ne convient pas à ce type de question.',
            'correct_index.max' => 'La bonne réponse doit faire partie des choix.',
            'hints.required' => 'Ajoute au moins un indice.',
            'hints.*.max' => 'Un indice dépasse 120 caractères.',
            'text.required' => 'Écris la question.',
            'text.max' => 'La question dépasse 200 caractères.',
            'explanation.max' => "L'explication dépasse 300 caractères.",
        ])->validate();
    }

    /** Annule l'opération si elle vide un jeu : il lui faut un minimum de questions actives. */
    public function keepEnough(Question $before): void
    {
        $minimum = config("maarifa.min_questions.$before->kind");
        $left = Question::where(['is_active' => true, 'space' => $before->space, 'kind' => $before->kind])
            ->when($before->kind === 'quiz', fn ($q) => $q->where('difficulty', $before->difficulty))->count();
        abort_if($before->is_active && $left < $minimum, 409, "Impossible : il faut garder au moins $minimum questions actives de ce type dans cet espace. Ajoute d'abord une autre question.");
    }
}
