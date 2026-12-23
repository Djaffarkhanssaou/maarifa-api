<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Import et export pour Excel : fichier CSV séparé par des points-virgules. */
class QuestionCsv
{
    private const COLUMNS = [
        'code', 'type', 'espace', 'theme', 'niveau', 'question', 'bonne_reponse', 'reponse_2', 'reponse_3', 'reponse_4',
        'indice_1', 'indice_2', 'indice_3', 'explication', 'active',
    ];

    private const KINDS = ['quiz' => 'Quiz', 'truefalse' => 'Vrai ou faux', 'riddle' => 'Énigme', 'whoami' => 'Qui suis-je', 'word' => 'Mot mystère'];

    private const LEVELS = ['debutant' => 'Facile', 'confirme' => 'Moyen', 'expert' => 'Difficile'];

    public const MAX_ROWS = 2000;

    public function __construct(private QuestionEditor $editor) {}

    /** @param resource $out */
    public function write($out, iterable $questions): void
    {
        fwrite($out, "\xEF\xBB\xBF"); // Excel reconnaît ainsi les accents
        $this->line($out, self::COLUMNS);
        foreach ($questions as $q) {
            $wrong = $q->options;
            unset($wrong[$q->correct_index]);
            $this->line($out, [
                $q->publicCode(), self::KINDS[$q->kind], ucfirst($q->space), ucfirst($q->category), self::LEVELS[$q->difficulty], $q->text,
                $q->correctAnswer(), ...array_pad(array_values($wrong), 3, ''), ...array_pad($q->hints ?? [], 3, ''),
                $q->explanation, $q->is_active ? 'oui' : 'non',
            ]);
        }
    }

    /** Vérifie tout le fichier, puis enregistre tout ou rien. */
    public function import(string $content, bool $dryRun): array
    {
        $rows = $this->rows($content);
        $errors = [];
        $created = $updated = 0;
        $seen = Question::get(['id', 'space', 'kind', 'text', 'options', 'correct_index'])->keyBy(fn (Question $q) => $this->key($q))->map->id->all();

        DB::beginTransaction();
        $touched = [];
        foreach ($rows as $number => $row) {
            try {
                $question = $this->find($row['code'] ?? '');
                $data = $this->editor->validate($this->parse($row));
                $key = $this->key(new Question($data));
                if (isset($seen[$key]) && $seen[$key] !== $question?->id) {
                    throw ValidationException::withMessages(['text' => 'Cette question existe déjà.']);
                }
                if ($question) {
                    $before = $question->replicate();
                    // Mêmes réponses dans un autre ordre : ce n'est pas une modification.
                    if ($question->correctAnswer() === $data['options'][$data['correct_index']] && ! array_diff($data['options'], $question->options)) {
                        unset($data['options'], $data['correct_index']);
                    }
                    $question->fill($data);
                    if ($question->isDirty()) {
                        $question->save();
                        $touched[] = $before;
                        $updated++;
                    }
                } else {
                    $question = Question::create($data);
                    $created++;
                }
                $seen[$key] = $question->id;
            } catch (ValidationException $e) {
                $errors[] = ['line' => $number, 'text' => Str::limit($row['question'] ?? '', 60), 'message' => $e->validator->errors()->first()];
            }
        }

        if (! $dryRun && ! $errors) {
            foreach ($touched as $before) {
                $this->editor->keepEnough($before); // l'exception annule la transaction, voir le contrôleur
            }
            DB::commit();
        } else {
            DB::rollBack();
        }

        return [
            'rows' => count($rows), 'created' => $created, 'updated' => $updated, 'unchanged' => count($rows) - $created - $updated - count($errors),
            'errors' => array_slice($errors, 0, 50), 'error_count' => count($errors), 'saved' => ! $dryRun && ! $errors,
        ];
    }

    private function rows(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252'); // « CSV » simple d'Excel
        }
        $first = strtok($content, "\r\n") ?: '';
        $separator = collect([';', "\t", ','])->sortByDesc(fn (string $s) => substr_count($first, $s))->first();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $header = array_map(fn (?string $h) => Str::slug((string) $h, '_'), fgetcsv($stream, null, $separator, '"', '') ?: []);
        $missing = array_diff(['type', 'espace', 'theme', 'niveau', 'question', 'bonne_reponse'], $header);
        abort_if($missing, 422, 'Colonnes manquantes : '.implode(', ', $missing).'. Pars du modèle fourni par le bouton Exporter.');

        $rows = [];
        for ($number = 2; ($cells = fgetcsv($stream, null, $separator, '"', '')) !== false; $number++) {
            if (trim(implode('', $cells)) === '') {
                continue;
            }
            abort_if(count($rows) >= self::MAX_ROWS, 422, 'Le fichier dépasse '.self::MAX_ROWS.' questions. Coupe-le en plusieurs parties.');
            $cells = array_slice(array_pad($cells, count($header), ''), 0, count($header));
            $rows[$number] = array_combine($header, array_map(fn (?string $c) => preg_replace("/^'(?=[=+\-@])/", '', trim((string) $c)), $cells));
        }
        abort_if(! $rows, 422, 'Le fichier ne contient aucune question.');

        return $rows;
    }

    private function parse(array $row): array
    {
        $plain = fn (string $column) => Str::slug($row[$column] ?? '', ' ');
        $lookup = fn (array $labels, string $value) => collect($labels)->search(fn ($label, $key) => in_array($value, [$key, Str::slug($label, ' ')], true)) ?: $value;
        $kind = $lookup(self::KINDS, $plain('type'));
        $options = [$row['bonne_reponse'], $row['reponse_2'] ?? '', $row['reponse_3'] ?? '', $row['reponse_4'] ?? ''];
        $correct = 0;
        if ($kind === 'word') {
            $options = [$row['bonne_reponse']];
        } elseif ($kind === 'truefalse') {
            $correct = ['vrai' => 0, 'faux' => 1][$plain('bonne_reponse')] ?? 0;
            $options = isset(['vrai' => 1, 'faux' => 1][$plain('bonne_reponse')]) ? ['Vrai', 'Faux'] : [$row['bonne_reponse'], 'Faux'];
        }
        $hints = array_values(array_filter([$row['indice_1'] ?? '', $row['indice_2'] ?? '', $row['indice_3'] ?? ''], fn (string $h) => $h !== ''));
        $category = $plain('theme');

        return [
            'kind' => $kind, 'space' => $plain('espace'), 'category' => $category === 'couleurs et formes' ? 'formes' : $category,
            'difficulty' => $lookup(self::LEVELS, $plain('niveau')), 'text' => $row['question'], 'options' => $options, 'correct_index' => $correct,
            'hints' => $hints ?: null, 'explanation' => ($row['explication'] ?? '') ?: null,
            'is_active' => ! in_array($plain('active'), ['non', 'no', '0', 'faux', 'false'], true),
        ];
    }

    private function find(string $code): ?Question
    {
        if ($code === '') {
            return null;
        }
        $question = Question::findByPublicCode($code);
        if (! $question) {
            throw ValidationException::withMessages(['code' => "Code inconnu : « $code ». Laisse la case vide pour une nouvelle question."]);
        }

        return $question;
    }

    private function key(Question $q): string
    {
        return Str::lower("$q->space|$q->kind|$q->text|".$q->correctAnswer());
    }

    private function line($out, array $cells): void
    {
        // Un texte commençant par = + - ou @ serait exécuté comme une formule par Excel.
        fputcsv($out, array_map(fn ($c) => preg_match('/^[=+\-@]/', (string) $c) ? "'$c" : $c, $cells), ';', '"', '');
    }
}
