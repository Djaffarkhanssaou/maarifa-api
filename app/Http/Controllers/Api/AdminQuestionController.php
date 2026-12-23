<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Duel;
use App\Models\Question;
use App\Services\QuestionCsv;
use App\Services\QuestionEditor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminQuestionController extends Controller
{
    public function __construct(private QuestionEditor $editor) {}

    public function index(Request $request): JsonResponse
    {
        $page = $this->filtered($request)->paginate(20);

        return response()->json(['questions' => $page->items(), 'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage()]);
    }

    public function export(Request $request, QuestionCsv $csv): StreamedResponse
    {
        $questions = $this->filtered($request)->get();

        return response()->streamDownload(
            fn () => $csv->write(fopen('php://output', 'w'), $questions), 'questions-maarifa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /** « check » vérifie le fichier sans rien enregistrer. */
    public function import(Request $request, QuestionCsv $csv): JsonResponse
    {
        $request->validate(['file' => 'required|file|max:2000|extensions:csv,txt', 'check' => 'boolean'], [
            'file.extensions' => 'Choisis un fichier CSV. Dans Excel : Enregistrer sous, puis « CSV UTF-8 ».',
            'file.max' => 'Le fichier dépasse 2 Mo.',
        ]);
        $level = DB::transactionLevel();
        try {
            $report = $csv->import($request->file('file')->get(), $request->boolean('check'));
        } catch (\Throwable $e) {
            DB::rollBack($level);
            throw $e;
        }
        $request->attributes->set('audit.skip', ! $report['saved']);
        $request->attributes->set('audit.target', "{$report['created']} ajoutée(s), {$report['updated']} modifiée(s)");

        return response()->json($report);
    }

    private function filtered(Request $request): Builder
    {
        $request->validate(['active' => 'nullable|in:0,1', 'search' => 'nullable|string|max:100', 'sort' => 'nullable|in:hardest,easiest']);
        $query = Question::query();
        foreach (['space', 'kind', 'category', 'difficulty'] as $field) {
            $query->when($request->string($field)->value(), fn ($q, $value) => $q->where($field, $value));
        }
        $query->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->input('active') === '1'));
        $query->when($request->input('search'), fn ($q, $text) => $q->where(
            // SQLite ne rapproche pas « é » et « É » : on cherche aussi avec la majuscule.
            function ($w) use ($text) {
                foreach (['text', 'explanation'] as $field) {
                    $w->orWhereLike($field, "%$text%")->orWhereLike($field, '%'.Str::ucfirst($text).'%');
                }
            }
        ));
        // Un taux de réussite n'a de sens qu'après quelques réponses.
        $query->when($request->input('sort'), fn ($q, $sort) => $q->where('times_answered', '>=', 5)
            ->orderByRaw('times_correct * 1.0 / times_answered '.($sort === 'hardest' ? 'asc' : 'desc')));

        return $query->latest('id');
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['question' => Question::create($this->editor->validate($request->all() + ['is_active' => true]))], 201);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        // Les règles dépendent du type : on valide toujours la question complète.
        $data = $this->editor->validate($request->all() + $question->only($question->getFillable()));
        DB::transaction(function () use ($question, $data) {
            $before = $question->replicate();
            $question->update($data);
            $this->editor->keepEnough($before);
        });

        return response()->json(['question' => $question]);
    }

    public function destroy(Question $question): JsonResponse
    {
        abort_if($question->code !== null, 409, "Cette question est livrée avec l'application : désactive-la au lieu de la supprimer.");
        $used = Challenge::where('ends_at', '>', now())->whereJsonContains('question_ids', $question->id)->exists()
            || Duel::whereIn('status', ['waiting', 'playing'])->whereJsonContains('question_ids', $question->id)->exists();
        abort_if($used, 409, 'Cette question sert dans une épreuve en cours. Désactive-la, puis supprime-la plus tard.');
        DB::transaction(function () use ($question) {
            $question->delete();
            $this->editor->keepEnough($question);
        });

        return response()->json(['deleted' => true]);
    }
}
