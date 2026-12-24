<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamPaper;
use App\Models\User;
use App\Services\ExamService;
use App\Services\GameSettings;
use App\Services\NameFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Examen écrit « Créer un site web », réservé à l'espace Expert : seul, ou en duel sur le même sujet. */
class ExamController extends Controller
{
    private const MAX_PLAYERS = 100;

    /** Copies de duel non notées qu'une personne peut avoir en même temps. */
    private const MAX_PENDING = 5;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $papers = ExamPaper::with('exam')->where('user_id', $user->id)->latest('id')->take(40)->get();
        $exams = Exam::whereIn('id', $papers->pluck('exam_id')->filter())->withCount('papers')->latest('id')->get();

        return response()->json([
            'papers' => $papers->whereNull('exam_id')->values()->map->summary(),
            'groups' => $user->online_play ? $exams->map(fn (Exam $e) => $e->summary() + ['status' => $papers->firstWhere('exam_id', $e->id)->status]) : [],
        ]);
    }

    /** Ouvre un nouveau sujet, ou reprend celui qui est commencé. */
    public function start(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $user = User::lockForUpdate()->find($request->user()->id);
            $papers = ExamPaper::where('user_id', $user->id)->whereNull('exam_id')->latest('id')->get();
            $draft = $papers->firstWhere('status', 'draft');
            if (! $draft) {
                GameSettings::ensureEnabled('web_course');
                abort_if($papers->contains('status', 'submitted'), 409, 'Ta copie est en cours de correction. Tu pourras recommencer après ta note.');
                $draft = ExamPaper::create(['user_id' => $user->id, 'question_ids' => ExamService::draw($papers->pluck('question_ids')->flatten()->all())]);
            }

            return $this->paper($draft);
        });
    }

    public function show(Request $request, ExamPaper $paper): JsonResponse
    {
        $this->mine($request, $paper);
        if ($paper->status === 'graded' && ! $paper->seen) {
            $paper->update(['seen' => true]);
        }

        return $this->paper($paper);
    }

    public function submit(Request $request, ExamPaper $paper): JsonResponse
    {
        $this->mine($request, $paper);
        $answers = $request->validate(['answers' => 'required|array|max:10', 'answers.*' => 'nullable|string|max:4000'], ['answers.*.max' => 'Une réponse dépasse 4000 caractères.'])['answers'];
        $answers = array_filter(array_intersect_key($answers, array_flip($paper->question_ids)), fn (?string $text) => trim((string) $text) !== '');
        abort_if(! $answers, 422, 'Réponds à au moins une question avant d\'envoyer.');

        return DB::transaction(function () use ($paper, $answers) {
            $paper = ExamPaper::lockForUpdate()->find($paper->id);
            abort_if($paper->status !== 'draft', 409, 'Cette copie est déjà envoyée.');
            abort_if($paper->exam && ! $paper->exam->isOpen(), 409, 'Le temps est écoulé : cet examen est terminé.');
            $paper->update(['answers' => $answers, 'status' => 'submitted', 'submitted_at' => now()]);

            return $this->paper($paper);
        });
    }

    public function createGroup(Request $request): JsonResponse
    {
        GameSettings::ensureEnabled('web_course');
        $data = $request->validate(['name' => ['required', 'string', 'min:3', 'max:40', NameFilter::rule()], 'hours' => ['required', Rule::in([1, 24, 72, 168])]]);

        return DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->find($request->user()->id);
            $this->ensureRoom($user);
            $exam = Exam::create([
                'code' => strtoupper(Str::random(8)), 'name' => $data['name'], 'creator_id' => $user->id,
                'ends_at' => now()->addHours((int) $data['hours']), 'question_ids' => ExamService::draw(),
            ]);
            $exam->papers()->create(['user_id' => $user->id, 'question_ids' => $exam->question_ids]);

            return $this->group($exam, $user)->setStatusCode(201);
        });
    }

    public function joinGroup(Request $request): JsonResponse
    {
        $code = strtoupper(trim($request->validate(['code' => 'required|string|max:30'])['code']));

        return DB::transaction(function () use ($request, $code) {
            $user = User::lockForUpdate()->find($request->user()->id);
            $exam = Exam::where('code', $code)->lockForUpdate()->first();
            abort_if(! $exam, 404, 'Aucun examen ne correspond à ce code.');
            if (! $exam->papers()->where('user_id', $user->id)->exists()) {
                abort_if(! $exam->isOpen(), 409, 'Cet examen est terminé.');
                abort_if($exam->papers()->count() >= self::MAX_PLAYERS, 409, 'Cet examen est complet.');
                $this->ensureRoom($user);
                $exam->papers()->create(['user_id' => $user->id, 'question_ids' => $exam->question_ids]);
            }

            return $this->group($exam, $user);
        });
    }

    public function showGroup(Request $request, Exam $exam): JsonResponse
    {
        return $this->group($exam, $request->user());
    }

    private function mine(Request $request, ExamPaper $paper): void
    {
        abort_if($paper->user_id !== $request->user()->id, 404, 'Copie introuvable.');
    }

    private function ensureRoom(User $user): void
    {
        $pending = ExamPaper::where('user_id', $user->id)->whereNotNull('exam_id')
            ->where(fn ($q) => $q->where('status', 'submitted')->orWhere(fn ($q) => $q->where('status', 'draft')->whereHas('exam', fn ($q) => $q->where('ends_at', '>', now()))))->count();
        abort_if($pending >= self::MAX_PENDING, 409, 'Tu as déjà '.self::MAX_PENDING.' examens en cours. Attends la fin de l\'un d\'eux.');
    }

    private function paper(ExamPaper $paper): JsonResponse
    {
        // Le corrigé d'un duel attend la fin : sinon une personne notée pourrait le donner aux autres.
        $guide = $paper->status === 'graded' && ! $paper->exam?->isOpen();

        return response()->json(['paper' => $paper->summary() + [
            'comment' => $paper->comment, 'ends_at' => $paper->exam?->ends_at->toIso8601String(),
            'closed' => $paper->exam !== null && ! $paper->exam->isOpen(), 'questions' => $paper->sheet($guide),
        ]]);
    }

    private function group(Exam $exam, User $user): JsonResponse
    {
        $mine = $exam->papers()->where('user_id', $user->id)->first() ?? abort(403, 'Tu ne participes pas à cet examen.');
        $papers = $exam->papers()->with('user')->where('status', '!=', 'draft')
            ->whereHas('user', fn ($q) => $q->where('id', $user->id)->orWhere('online_play', true))
            ->whereNotIn('user_id', $user->hiddenPlayers())->get()
            ->sortBy([fn ($a, $b) => ($b->score ?? -1) <=> ($a->score ?? -1), fn ($a, $b) => $a->submitted_at <=> $b->submitted_at])->values();
        $creator = $exam->creator;

        return response()->json([
            'exam' => $exam->summary() + ['creator' => $creator && ! $creator->isStaff() && ! $creator->is($user) ? $creator->username : null],
            'paper' => $mine->summary(),
            'ranking' => $papers->map(fn (ExamPaper $p) => [
                'username' => $p->user->username, 'avatar' => $p->user->avatar_url ?? 'paw', 'score' => $p->score, 'me' => $p->user_id === $user->id,
            ]),
        ]);
    }
}
