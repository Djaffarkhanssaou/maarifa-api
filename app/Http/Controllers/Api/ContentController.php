<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Services\GameSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ce que l'application télécharge à l'ouverture, avec ou sans compte. */
class ContentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            // La liste des mots interdits reste sur le serveur.
            'settings' => collect(GameSettings::current())->except('banned_words'),
            'announcements' => Announcement::visible()->latest('id')->take(10)->get(['id', 'title', 'body', 'space', 'ends_on']),
            // Sans aucune fiche en base, l'application garde les siennes.
            'lessons' => Lesson::exists() ? Lesson::where('is_active', true)->orderBy('id')->get()->map(fn (Lesson $l) => [
                'id' => $l->code ?? "api-$l->id", 'space' => $l->space, 'theme' => $l->theme,
                'title' => $l->title, 'body' => $l->body, 'points' => $l->points,
            ]) : null,
        ]);
    }

    /** Signalement d'une question par un joueur, connecté ou non. */
    public function report(Request $request): JsonResponse
    {
        $data = $request->validate(['question' => 'required|string|max:40', 'reason' => ['required', Rule::in(QuestionReport::REASONS)]]);
        $question = Question::findByPublicCode($data['question']);
        abort_if(! $question, 404, 'Question introuvable.');
        $user = auth('sanctum')->id();
        $values = ['question_id' => $question->id, 'user_id' => $user, 'reason' => $data['reason'], 'resolved' => false];
        $user ? QuestionReport::firstOrCreate($values) : QuestionReport::create($values);

        return response()->json(['message' => 'Merci, nous allons vérifier cette question.'], 201);
    }
}
