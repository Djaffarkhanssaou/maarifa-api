<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Duel;
use App\Models\Entry;
use App\Models\ExamPaper;
use App\Models\GameResult;
use App\Models\PlayerReport;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\User;
use App\Services\NameFilter;
use App\Services\QuestionPicker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Tableau de bord et compétitions. Les questions et les joueurs ont leur propre contrôleur. */
class AdminController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toProfile(), 'permissions' => config('maarifa.roles')[$request->user()->role]]);
    }

    public function stats(Request $request): JsonResponse
    {
        $data = $request->validate(['days' => 'nullable|integer|in:7,14,30,90', 'space' => ['nullable', Rule::in(config('maarifa.spaces'))]]);
        $days = (int) ($data['days'] ?? 14);
        $space = $data['space'] ?? null;
        $from = today()->subDays($days - 1);
        $inSpace = fn ($q) => $q->when($space, fn ($q) => $q->where('space', $space));
        $games = fn () => $inSpace(GameResult::where('created_at', '>=', $from));

        $perDay = $games()->selectRaw('date(created_at) as day, count(*) as games, count(distinct user_id) as players')->groupBy('day')->get()->keyBy('day');
        $signups = $inSpace(User::where('created_at', '>=', $from))->selectRaw('date(created_at) as day, count(*) as n')->groupBy('day')->pluck('n', 'day');
        $returning = $games()->select('user_id')->groupBy('user_id')->havingRaw('count(distinct date(created_at)) > 1')->get()->count();

        return response()->json([
            'now' => $this->totals($inSpace, $from, now()->addMinute()) + ['returning' => $returning],
            'before' => $this->totals($inSpace, $from->copy()->subDays($days), $from),
            'players_total' => $inSpace(User::query())->count(),
            'activity' => collect(range(0, $days - 1))->map(function (int $i) use ($from, $perDay, $signups) {
                $day = $from->copy()->addDays($i)->toDateString();

                return ['day' => $day, 'games' => (int) ($perDay[$day]->games ?? 0), 'players' => (int) ($perDay[$day]->players ?? 0), 'signups' => (int) ($signups[$day] ?? 0)];
            }),
            'top_games' => $games()->selectRaw('mode, count(*) as n')->groupBy('mode')->orderByDesc('n')->take(6)->get(),
            'top_players' => $games()->selectRaw('user_id, sum(xp_gained) as xp, count(*) as n')->groupBy('user_id')->orderByDesc('xp')->take(5)->with('user')->get()
                ->map(fn ($r) => ['username' => $r->user->username, 'space' => $r->user->space, 'xp' => (int) $r->xp, 'games' => $r->n]),
            'recent' => $inSpace(GameResult::with('user'))->latest('id')->take(8)->get()
                ->map(fn (GameResult $r) => ['id' => $r->id, 'username' => $r->user->username, 'mode' => $r->mode, 'score' => $r->score, 'total' => $r->total, 'at' => $r->created_at]),
            'questions' => Question::where('is_active', true)->selectRaw('space, kind, count(*) as n')->groupBy('space', 'kind')->get(),
            'players_by_space' => User::selectRaw('space, count(*) as n')->groupBy('space')->pluck('n', 'space'),
            'todo' => [
                'reports' => QuestionReport::where('resolved', false)->distinct()->count('question_id'),
                'reported_players' => PlayerReport::where('resolved', false)->distinct()->count('player_id'),
                'flagged_names' => User::where('role', 'user')->pluck('username')->filter(NameFilter::refuses(...))->count(),
                'papers' => ExamPaper::where('status', 'submitted')->count(),
                'open_tournaments' => Challenge::where('type', 'tournament')->where('ends_at', '>', now())->count(),
                'paused_games' => count(config('maarifa.disabled_games')),
            ],
        ]);
    }

    private function totals(\Closure $inSpace, $from, $to): array
    {
        $r = $inSpace(GameResult::where('created_at', '>=', $from)->where('created_at', '<', $to))
            ->selectRaw('count(*) as games, count(distinct user_id) as players, sum(score) as score, sum(total) as total')->toBase()->first();

        return [
            'games' => (int) $r->games, 'players' => (int) $r->players, 'success' => $r->total ? (int) round(100 * $r->score / $r->total) : null,
            'signups' => $inSpace(User::where('created_at', '>=', $from)->where('created_at', '<', $to))->count(),
        ];
    }

    public function challenges(Request $request): JsonResponse
    {
        $page = Challenge::withCount('entries')
            ->where('type', $request->input('type') === 'daily' ? 'daily' : 'tournament')
            ->when($request->input('space'), fn ($q, $space) => $q->where('space', $space))
            ->latest('id')->paginate(20);
        $creators = User::whereIn('id', collect($page->items())->pluck('creator_id')->filter())->pluck('username', 'id');

        return response()->json([
            'challenges' => collect($page->items())->map(fn (Challenge $c) => $this->summary($c) + ['creator' => $creators[$c->creator_id] ?? null]),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    public function challenge(Challenge $challenge): JsonResponse
    {
        $entries = $challenge->entries()->with('user')->orderByDesc('done')->orderByDesc('points')->orderBy('time_ms')->take(100)->get();

        return response()->json(['challenge' => $this->summary($challenge), 'entries' => $entries->map(fn (Entry $e) => $e->toPublic(0))]);
    }

    /** Tournoi officiel : l'administrateur le crée sans y participer et communique le code. */
    public function createTournament(Request $request, QuestionPicker $picker): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:40',
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
            'days' => 'required|integer|min:1|max:30',
        ]);
        $challenge = Challenge::create([
            'code' => strtoupper(Str::random(8)), 'type' => 'tournament', 'name' => $data['name'], 'space' => $data['space'],
            'creator_id' => $request->user()->id, 'ends_at' => now()->addDays((int) $data['days']),
            'question_ids' => $picker->pick($data['space'], config('maarifa.tournament_questions')),
        ]);

        return response()->json(['challenge' => $this->summary($challenge)], 201);
    }

    public function renameTournament(Request $request, Challenge $challenge): JsonResponse
    {
        $this->tournamentOnly($challenge);
        $challenge->update($request->validate(['name' => 'required|string|min:3|max:40']));

        return response()->json(['challenge' => $this->summary($challenge)]);
    }

    public function closeTournament(Challenge $challenge): JsonResponse
    {
        $this->tournamentOnly($challenge);
        abort_if(! $challenge->isOpen(), 409, 'Ce tournoi est déjà terminé.');
        $challenge->update(['ends_at' => now()]);

        return response()->json(['challenge' => $this->summary($challenge)]);
    }

    public function duels(Request $request): JsonResponse
    {
        $page = Duel::with('entries.user')
            ->when($request->input('space'), fn ($q, $space) => $q->where('space', $space))
            ->latest('id')->paginate(20);

        return response()->json([
            'duels' => collect($page->items())->map(fn (Duel $d) => [
                'id' => $d->id, 'code' => $d->code, 'variant' => $d->variant, 'space' => $d->space, 'status' => $d->status, 'created_at' => $d->created_at,
                'players' => $d->entries->map(fn (Entry $e) => $e->toPublic(0) + ['winner' => $d->winner_id === $e->user_id]),
            ]),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    private function tournamentOnly(Challenge $challenge): void
    {
        abort_if($challenge->type !== 'tournament', 422, 'Le défi du jour est automatique et ne se modifie pas.');
    }

    private function summary(Challenge $c): array
    {
        return [
            'id' => $c->id, 'code' => $c->code, 'type' => $c->type, 'name' => $c->name, 'space' => $c->space, 'open' => $c->isOpen(),
            'ends_at' => $c->ends_at, 'created_at' => $c->created_at, 'total' => count($c->question_ids), 'players' => $c->entries_count ?? $c->entries()->count(),
        ];
    }
}
