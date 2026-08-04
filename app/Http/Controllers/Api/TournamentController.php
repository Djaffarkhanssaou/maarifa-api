<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\Notification;
use Illuminate\Http\Request;

class TournamentController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $tournaments = Tournament::where('is_active', true)->orderBy('ends_at')->get();
        return response()->json(['tournaments' => $tournaments->map(fn($t) => [
            'id'           => $t->id,
            'name'         => $t->name,
            'description'  => $t->description,
            'type'         => $t->type,
            'participants' => TournamentParticipant::where('tournament_id',$t->id)->count(),
            'ends_at'      => $t->ends_at,
            'is_active'    => $t->is_active,
            'joined'       => TournamentParticipant::where('tournament_id',$t->id)->where('user_id',$userId)->exists(),
        ])]);
    }

    public function join(Request $request, $id)
    {
        $tournament = Tournament::findOrFail($id);
        $me = $request->user();
        TournamentParticipant::firstOrCreate(['tournament_id'=>$tournament->id,'user_id'=>$me->id]);
        Notification::create([
            'user_id' => $me->id, 'type' => 'info',
            'title'   => 'Tournoi rejoint !',
            'body'    => 'Tu participes au '.$tournament->name.' !',
        ]);
        return response()->json(['joined' => true]);
    }

    public function leaderboard(Request $request, $id)
    {
        $userId = $request->user()->id;
        $entries = TournamentParticipant::where('tournament_id',$id)
            ->with('user:id,username,avatar_url,level')
            ->orderByDesc('score')->take(50)->get();
        return response()->json(['leaderboard' => $entries->values()->map(fn($e,$i) => [
            'rank'            => $i+1,
            'username'        => $e->user->username ?? '?',
            'level'           => $e->user->level ?? 1,
            'avatar_index'    => $e->user->avatar_url ?? '0',
            'score'           => $e->score,
            'is_current_user' => $e->user_id === $userId,
        ])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'type'        => 'required|in:weekly,monthly,national',
            'ends_at'     => 'required|date|after:now',
        ]);
        $data['is_active'] = true;
        return response()->json(['tournament' => Tournament::create($data)], 201);
    }

    public function update(Request $request, $id)
    {
        $t = Tournament::findOrFail($id);
        $t->update($request->only(['name','description','type','ends_at','is_active']));
        return response()->json(['tournament' => $t]);
    }

    public function destroy($id)
    {
        Tournament::findOrFail($id)->delete();
        return response()->json(['deleted' => true]);
    }
}
