<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamPaper;
use App\Models\User;
use App\Services\ExamService;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Correction des copies et examens en duel. */
class AdminExamController extends Controller
{
    public function papers(Request $request): JsonResponse
    {
        $graded = $request->input('status') === 'graded';
        $page = ExamPaper::with(['user', 'exam'])->where('status', $graded ? 'graded' : 'submitted')
            ->when($graded, fn ($q) => $q->latest('graded_at'), fn ($q) => $q->oldest('submitted_at'))->paginate(20);

        return response()->json([
            'papers' => collect($page->items())->map(fn (ExamPaper $p) => $p->summary() + ['username' => $p->user->username]),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    public function paper(ExamPaper $paper): JsonResponse
    {
        abort_if($paper->status === 'draft', 409, "Cette copie n'est pas encore envoyée.");

        return response()->json(['paper' => $paper->summary() + ['username' => $paper->user->username, 'comment' => $paper->comment, 'questions' => $paper->sheet(true)]]);
    }

    /** Note une copie. Une copie déjà notée peut être corrigée de nouveau, sans redonner de récompense. */
    public function grade(Request $request, ExamPaper $paper, ProgressionService $progression): JsonResponse
    {
        abort_if($paper->status === 'draft', 409, "Cette copie n'est pas encore envoyée.");
        $rules = ['marks' => 'required|array', 'comment' => 'nullable|string|max:1000'];
        foreach (ExamService::questions($paper->question_ids) as $q) {
            $rules["marks.{$q['id']}"] = ['required', 'numeric', 'min:0', "max:{$q['points']}", 'multiple_of:0.5'];
        }
        $data = $request->validate($rules, [
            'marks.*.required' => 'Donne une note à chaque question.', 'marks.*.max' => 'Une note dépasse le maximum de la question.',
            'marks.*.min' => 'Une note ne peut pas être négative.', 'marks.*.multiple_of' => 'Les notes vont de demi-point en demi-point.',
        ]);
        $marks = array_map(floatval(...), array_intersect_key($data['marks'], array_flip($paper->question_ids)));

        DB::transaction(function () use ($paper, $marks, $data, $progression, $request) {
            $row = ExamPaper::lockForUpdate()->find($paper->id);
            [$first, $before] = [$row->status === 'submitted', $row->score];
            $row->update([
                'marks' => $marks, 'score' => array_sum($marks), 'comment' => $data['comment'] ?? null,
                'status' => 'graded', 'seen' => false, 'graded_at' => now(),
            ]);
            if ($first) {
                $progression->credit(User::lockForUpdate()->find($row->user_id), (int) round($row->score * config('maarifa.xp_per_correct')), (int) round($row->score * config('maarifa.coins_per_correct')));
            }
            $request->attributes->set('audit.target', $row->user->username);
            $request->attributes->set('audit.changes', ['score' => [$before, $row->score]]);
        });

        return $this->paper($paper->refresh());
    }

    public function exams(): JsonResponse
    {
        $page = Exam::with('creator')->withCount('papers')->latest('id')->paginate(20);

        return response()->json([
            'exams' => collect($page->items())->map(fn (Exam $e) => $e->summary() + ['creator' => $e->creator?->username]),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    /** Change un nom choquant ou mal écrit. */
    public function renameExam(Request $request, Exam $exam): JsonResponse
    {
        $before = $exam->name;
        $exam->update($request->validate(['name' => 'required|string|min:3|max:40']));
        $request->attributes->set('audit.target', $exam->code);
        $request->attributes->set('audit.changes', ['name' => [$before, $exam->name]]);

        return response()->json(['exam' => $exam->summary()]);
    }

    /** Examen officiel : l'administrateur communique le code sans y participer. */
    public function createExam(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|min:3|max:40', 'hours' => ['required', Rule::in([1, 24, 72, 168])]]);
        $exam = Exam::create([
            'code' => strtoupper(Str::random(8)), 'name' => $data['name'], 'creator_id' => $request->user()->id,
            'ends_at' => now()->addHours((int) $data['hours']), 'question_ids' => ExamService::draw(),
        ]);

        return response()->json(['exam' => $exam->summary()], 201);
    }
}
