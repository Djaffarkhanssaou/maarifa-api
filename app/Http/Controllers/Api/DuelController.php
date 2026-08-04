<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Events\DuelAnswerSubmitted;
use App\Events\DuelFinished;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DuelController extends Controller
{
    public function find(Request $request)
    {
        $opponent = User::where('id', '!=', $request->user()->id)->inRandomOrder()->first();
        $code = strtoupper(Str::random(4));
        return response()->json([
            'duel_id'  => (string) Str::uuid(),
            'code'     => $code,
            'opponent' => $opponent ? [
                'id'           => $opponent->id,
                'username'     => $opponent->username,
                'level'        => $opponent->level,
                'xp'           => $opponent->xp,
                'avatar_index' => $opponent->avatar_url ?? '0',
            ] : null,
        ]);
    }

    public function create(Request $request)
    {
        $code = strtoupper(Str::random(6));
        return response()->json(['duel_id' => (string) Str::uuid(), 'code' => $code]);
    }

    public function join(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        return response()->json(['duel_id' => (string) Str::uuid(), 'joined' => true]);
    }

    public function submitAnswer(Request $request, $id)
    {
        $data = $request->validate([
            'question_index' => 'required|integer',
            'answer_index'   => 'required|integer',
            'time_ms'        => 'required|integer',
        ]);

        $user = $request->user();

        // Diffuse la réponse à l'adversaire en temps réel via Reverb/Pusher.
        broadcast(new DuelAnswerSubmitted(
            duelId:        $id,
            userId:        $user->id,
            score:         $data['answer_index'] >= 0 ? 1 : 0,
            questionIndex: $data['question_index'],
        ));

        return response()->json(['accepted' => true]);
    }

    public function end(Request $request, $id)
    {
        $request->validate([
            'won'            => 'sometimes|boolean',
            'my_score'       => 'sometimes|integer',
            'opponent_score' => 'sometimes|integer',
        ]);

        $user = $request->user();
        $user->duels_played += 1;
        if ($request->boolean('won')) {
            $user->duels_won += 1;
            $user->victories += 1;
            $user->xp    += 50;
            $user->coins += 25;
        }
        $user->save();

        // Notifie l'adversaire que le duel est terminé.
        broadcast(new DuelFinished(
            duelId:   $id,
            winnerId: $request->boolean('won') ? $user->id : 0,
            scores:   [
                'player'   => $request->input('my_score', 0),
                'opponent' => $request->input('opponent_score', 0),
            ],
        ));

        return response()->json([
            'ended'       => true,
            'duels_played'=> $user->duels_played,
            'duels_won'   => $user->duels_won,
        ]);
    }

    public function history(Request $request)
    {
        return response()->json(['duels' => []]);
    }
}
