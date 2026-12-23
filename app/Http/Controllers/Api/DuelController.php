<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Duel;
use App\Models\Entry;
use App\Services\AnswerService;
use App\Services\DuelService;
use App\Services\GameSettings;
use App\Services\QuestionPicker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Duels à distance : chaque téléphone interroge l'état du duel environ une fois par seconde. */
class DuelController extends Controller
{
    public function __construct(private DuelService $duels, private QuestionPicker $picker) {}

    public function create(Request $request): JsonResponse
    {
        [$space, $variant] = $this->options($request);

        return $this->present($request, $this->duels->create($request->user(), $space, $variant, false), 201);
    }

    public function find(Request $request): JsonResponse
    {
        [$space, $variant] = $this->options($request);

        return $this->present($request, $this->duels->find($request->user(), $space, $variant));
    }

    public function join(Request $request): JsonResponse
    {
        $code = strtoupper(trim($request->validate(['code' => 'required|string|max:10'])['code']));
        $duel = Duel::where('code', $code)->first();
        abort_if(! $duel, 404, 'Aucun duel ne correspond à ce code.');
        $request->user()->ensureSpace($duel->space);

        return $this->present($request, $this->duels->join($request->user(), $duel));
    }

    public function show(Request $request, Duel $duel): JsonResponse
    {
        return $this->present($request, $this->duels->refresh($request->user(), $duel));
    }

    public function questions(Request $request, Duel $duel): JsonResponse
    {
        $entry = $this->duels->entryOf($request->user(), $duel);
        abort_if($duel->status === 'waiting', 409, "Le duel n'a pas commencé.");

        return response()->json(['questions' => $this->picker->publicList(array_slice($duel->question_ids, $entry->answered)), 'seconds' => config('maarifa.seconds_per_question')]);
    }

    public function answer(Request $request, Duel $duel): JsonResponse
    {
        $data = $request->validate(['question_id' => 'required|integer', 'answer' => 'nullable|string']);

        return response()->json($this->duels->answer($request->user(), $duel, (int) $data['question_id'], $data['answer'] ?? null));
    }

    public function leave(Request $request, Duel $duel): JsonResponse
    {
        $this->duels->leave($request->user(), $duel);

        return response()->json(['left' => true]);
    }

    private function options(Request $request): array
    {
        $data = $request->validate([
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
            'variant' => ['required', Rule::in(['classic', 'brains'])],
        ]);
        abort_if($data['variant'] === 'brains' && $data['space'] === 'kids', 422, 'Le Duel des cerveaux est réservé aux Juniors et aux Experts.');

        GameSettings::ensureEnabled($data['variant'] === 'brains' ? 'brain_duel' : 'duel');

        return [$data['space'], $data['variant']];
    }

    private function present(Request $request, Duel $duel, int $status = 200): JsonResponse
    {
        $me = $request->user()->id;

        return response()->json(['duel' => [
            'code' => $duel->code, 'variant' => $duel->variant, 'space' => $duel->space, 'status' => $duel->status,
            'total' => count($duel->question_ids),
            'starts_in_ms' => $duel->started_ms ? max(0, $duel->started_ms - AnswerService::nowMs()) : null,
            'result' => $duel->status !== 'finished' ? null : match ($duel->winner_id) {
                null => 'draw', $me => 'won', default => 'lost',
            },
            'players' => $duel->entries()->with('user')->orderBy('id')->get()->map(fn (Entry $e) => $e->toPublic($me)),
        ]], $status);
    }
}
