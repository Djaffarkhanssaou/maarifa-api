<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\Question;

/** Corrige une réponse côté serveur : ni le score ni le temps ne viennent du téléphone. */
class AnswerService
{
    public static function nowMs(): int
    {
        return (int) now()->getTimestampMs();
    }

    public function answer(Entry $entry, array $questionIds, int $questionId, ?string $answer, int $startedMs, bool $speedBonus = false): array
    {
        abort_if($entry->done, 409, 'Tu as déjà terminé cette épreuve.');
        abort_if(($questionIds[$entry->answered] ?? null) !== $questionId, 409, "Cette question n'est pas la question en cours.");

        $question = Question::findOrFail($questionId);
        $now = self::nowMs();
        $elapsed = max(0, $now - max($startedMs, $entry->last_ms ?? 0));
        $limit = (config('maarifa.seconds_per_question') + config('maarifa.network_grace_seconds')) * 1000;

        $late = $elapsed > $limit;
        $correct = ! $late && $answer !== null && $answer === $question->correctAnswer();
        if ($correct) {
            $entry->correct++;
            $entry->points += $speedBonus ? 100 + max(0, 100 - intdiv($elapsed, 200)) : 1;
        }
        // Sert à repérer les questions trop dures ou trop faciles.
        Question::whereKey($questionId)->toBase()->incrementEach(['times_answered' => 1, 'times_correct' => (int) $correct]);
        $entry->answered++;
        $entry->time_ms += min($elapsed, $limit);
        $entry->last_ms = $now;
        $entry->done = $entry->answered >= count($questionIds);
        $entry->save();

        return [
            'correct' => $correct, 'late' => $late, 'answer' => $question->correctAnswer(),
            'explanation' => $question->explanation, 'points' => $entry->points, 'done' => $entry->done,
        ];
    }
}
