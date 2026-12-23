<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\JsonResponse;

class QuestionController extends Controller
{
    /** Banque complète, pour mettre à jour le contenu hors ligne de l'application. */
    public function bank(): JsonResponse
    {
        $levels = array_flip(['', 'debutant', 'confirme', 'expert']);

        return response()->json(['questions' => Question::where('is_active', true)->orderBy('id')->get()->map(function (Question $q) use ($levels) {
            $wrong = $q->options;
            unset($wrong[$q->correct_index]);

            return [
                'id' => $q->publicCode(), 'kind' => $q->kind, 'space' => $q->space, 'category' => $q->category,
                'level' => $levels[$q->difficulty] ?? 3, 'text' => $q->text, 'hints' => $q->hints ?? [],
                'options' => [$q->correctAnswer(), ...array_values($wrong)], 'explanation' => $q->explanation,
            ];
        }), 'inactive' => Question::where('is_active', false)->get(['id', 'code'])->map->publicCode()]);
    }
}
