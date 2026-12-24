<?php

namespace App\Models;

use App\Services\ExamService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Copie d'un joueur : en cours (draft), à corriger (submitted) ou notée (graded). */
class ExamPaper extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'draft', 'seen' => false];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array', 'answers' => 'array', 'marks' => 'array', 'score' => 'float',
            'seen' => 'boolean', 'submitted_at' => 'datetime', 'graded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function summary(): array
    {
        return [
            'id' => $this->id, 'title' => $this->exam->name ?? 'Examen final', 'group' => $this->exam_id !== null, 'status' => $this->status,
            'score' => $this->score, 'submitted_at' => $this->submitted_at?->toIso8601String(), 'graded_at' => $this->graded_at?->toIso8601String(),
        ];
    }

    /** Questions, réponses et notes. Le corrigé n'est joint que sur demande. */
    public function sheet(bool $guide): array
    {
        return array_map(fn (array $q) => [
            'id' => $q['id'], 'part' => $q['part'], 'points' => $q['points'], 'text' => $q['text'],
            'answer' => $this->answers[$q['id']] ?? '', 'mark' => $this->marks[$q['id']] ?? null,
        ] + ($guide ? ['guide' => $q['guide']] : []), ExamService::questions($this->question_ids));
    }
}
