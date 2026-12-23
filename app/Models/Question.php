<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'code', 'kind', 'space', 'text', 'options', 'correct_index', 'hints', 'explanation',
        'category', 'difficulty', 'is_piege', 'image_url', 'is_active',
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'hints' => 'array', 'correct_index' => 'integer', 'is_piege' => 'boolean', 'is_active' => 'boolean'];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(QuestionReport::class);
    }

    /** Identifiant connu de l'application. */
    public function publicCode(): string
    {
        return $this->code ?? "api-$this->id";
    }

    /** Retrouve une question par son code, « api-12 » ou son numéro. */
    public static function findByPublicCode(string $code): ?self
    {
        return preg_match('/^(?:api-)?(\d+)$/', $code, $m) ? self::find($m[1]) : self::firstWhere('code', $code);
    }

    public function correctAnswer(): string
    {
        return $this->options[$this->correct_index];
    }

    /** Version envoyée aux joueurs d'une épreuve : la bonne réponse n'y figure pas. */
    public function toPublic(): array
    {
        $options = $this->options;
        shuffle($options);

        return [
            'id' => $this->id, 'kind' => $this->kind, 'space' => $this->space, 'category' => $this->category,
            'difficulty' => $this->difficulty, 'text' => $this->text, 'hints' => $this->hints ?? [], 'options' => $options,
        ];
    }
}
