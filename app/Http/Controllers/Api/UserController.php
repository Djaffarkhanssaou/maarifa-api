<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\GameResult;
use App\Models\Friendship;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function updateProfile(Request $request)
    {
        $request->user()->update($request->only(['avatar_url','frame','title','country']));
        return response()->json(['updated' => true]);
    }

    public function stats(Request $request)
    {
        $u = $request->user();
        return response()->json([
            'questions_answered' => $u->questions_answered,
            'correct_answers'    => $u->correct_answers,
            'wrong_answers'      => $u->questions_answered - $u->correct_answers,
            'accuracy_percent'   => $u->questions_answered > 0 ? round(($u->correct_answers/$u->questions_answered)*100) : 0,
            'victories'          => $u->victories,
            'duels_played'       => $u->duels_played,
            'duels_won'          => $u->duels_won,
            'max_serie'          => $u->max_serie,
            'current_streak'     => $u->current_streak,
            'max_streak'         => $u->max_streak,
            'play_time_minutes'  => GameResult::where('user_id',$u->id)->sum('duration') / 60,
        ]);
    }

    public function badges(Request $request)
    {
        return response()->json(['badges' => $request->user()->badges ?? []]);
    }

    public function history(Request $request)
    {
        $results = GameResult::where('user_id',$request->user()->id)->latest()->take(30)->get();
        return response()->json(['history' => $results->map(fn($r) => [
            'id'         => $r->id,
            'mode'       => $r->mode,
            'score'      => $r->score,
            'total'      => $r->total,
            'serie'      => $r->serie,
            'xp_gained'  => $r->xp_gained,
            'duration'   => $r->duration,
            'won'        => $r->score >= ($r->total / 2),
            'created_at' => $r->created_at,
        ])]);
    }

    public function achievements(Request $request)
    {
        $u = $request->user();
        $badges = $u->badges ?? [];
        $defs = [
            ['id'=>'first_steps', 'name'=>'Premier pas',   'desc'=>'Réponds à 10 questions',   'req'=>10,   'current'=>$u->questions_answered],
            ['id'=>'connaisseur', 'name'=>'Connaisseur',   'desc'=>'Réponds à 100 questions',  'req'=>100,  'current'=>$u->questions_answered],
            ['id'=>'expert',      'name'=>'Expert',        'desc'=>'Réponds à 500 questions',  'req'=>500,  'current'=>$u->questions_answered],
            ['id'=>'maitre',      'name'=>'Maître',        'desc'=>'Réponds à 1000 questions', 'req'=>1000, 'current'=>$u->questions_answered],
            ['id'=>'dueliste',    'name'=>'Duéliste',      'desc'=>'Gagne 10 duels',           'req'=>10,   'current'=>$u->duels_won],
            ['id'=>'invincible',  'name'=>'Invincible',    'desc'=>'Gagne 50 duels',           'req'=>50,   'current'=>$u->duels_won],
            ['id'=>'assidu',      'name'=>'Assidu',        'desc'=>'7 jours consécutifs',      'req'=>7,    'current'=>$u->current_streak],
            ['id'=>'champion',    'name'=>'Champion',      'desc'=>'100 victoires',            'req'=>100,  'current'=>$u->victories],
        ];
        return response()->json(['achievements' => array_map(fn($a) => [
            'id'      => $a['id'],
            'name'    => $a['name'],
            'desc'    => $a['desc'],
            'req'     => $a['req'],
            'current' => min((int)$a['current'], $a['req']),
            'done'    => in_array($a['id'], $badges) || (int)$a['current'] >= $a['req'],
        ], $defs)]);
    }

    public function friends(Request $request)
    {
        $me = $request->user();
        $ids = Friendship::where('user_id',$me->id)->where('status','accepted')->pluck('friend_id');
        return response()->json(['friends' => User::whereIn('id',$ids)->get(['id','username','level','avatar_url','xp'])->map(fn($f) => [
            'id'=>$f->id,'username'=>$f->username,'level'=>$f->level,'avatar_index'=>$f->avatar_url??'0','xp'=>$f->xp,
        ])]);
    }

    public function onlineFriends(Request $request) { return $this->friends($request); }

    public function addFriend(Request $request)
    {
        $data = $request->validate(['user_id'=>'required']);
        $userId = (int) $data['user_id'];
        $me = $request->user();
        if (!User::find($userId)) return response()->json(['message'=>'Utilisateur introuvable.'],404);
        if ($userId === $me->id) return response()->json(['message'=>'Impossible de s\'ajouter soi-même.'],422);
        Friendship::firstOrCreate(['user_id'=>$me->id,'friend_id'=>$userId],['status'=>'accepted']);
        Friendship::firstOrCreate(['user_id'=>$userId,'friend_id'=>$me->id],['status'=>'accepted']);
        return response()->json(['added'=>true,'message'=>'Ami ajouté !']);
    }

    public function removeFriend(Request $request, $id)
    {
        $me = $request->user();
        Friendship::where('user_id',$me->id)->where('friend_id',$id)->delete();
        Friendship::where('user_id',$id)->where('friend_id',$me->id)->delete();
        return response()->json(['removed'=>true]);
    }

    public function searchUsers(Request $request)
    {
        $q = $request->q ?? '';
        $me = $request->user();
        return response()->json(['users' => User::where('username','like',"%$q%")->where('id','!=',$me->id)->take(15)->get(['id','username','level','avatar_url','xp'])->map(fn($u) => [
            'id'=>$u->id,'username'=>$u->username,'level'=>$u->level,'avatar_index'=>$u->avatar_url??'0','xp'=>$u->xp,
        ])]);
    }
}
