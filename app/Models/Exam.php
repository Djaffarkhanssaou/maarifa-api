<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Examen en duel : plusieurs personnes répondent au même sujet. */
class Exam extends Model
{
    protected $fillable = ['code', 'name', 'question_ids', 'creator_id', 'ends_at'];

    protected function casts(): array
    {
        return ['question_ids' => 'array', 'ends_at' => 'datetime'];
    }

    public function papers(): HasMany
    {
        return $this->hasMany(ExamPaper::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function isOpen(): bool
    {
        return $this->ends_at->isFuture();
    }

    public function summary(): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'name' => $this->name, 'open' => $this->isOpen(),
            'ends_at' => $this->ends_at->toIso8601String(), 'players' => $this->papers_count ?? $this->papers()->count(),
        ];
    }
}
