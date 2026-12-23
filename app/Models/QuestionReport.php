<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionReport extends Model
{
    /** Motifs fermés : aucun texte libre n'est demandé aux enfants. */
    public const REASONS = ['wrong_answer', 'typo', 'unclear', 'inappropriate'];

    protected $fillable = ['question_id', 'user_id', 'reason', 'resolved'];

    protected $attributes = ['resolved' => false];

    protected function casts(): array
    {
        return ['resolved' => 'boolean'];
    }
}
