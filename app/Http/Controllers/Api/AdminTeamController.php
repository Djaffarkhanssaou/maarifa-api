<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Guard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/** L'équipe d'administration : qui en fait partie, qui est connecté, et ajout d'une personne. */
class AdminTeamController extends Controller
{
    private const ACTIVE_MINUTES = 15;

    public function index(): JsonResponse
    {
        $team = User::whereIn('role', array_keys(config('maarifa.roles')))->orderBy('username')->get();
        $seen = PersonalAccessToken::where(['tokenable_type' => (new User)->getMorphClass(), 'name' => User::ADMIN_SESSION])
            ->whereIn('tokenable_id', $team->modelKeys())->where('expires_at', '>', now())
            ->groupBy('tokenable_id')->selectRaw('tokenable_id, max(coalesce(last_used_at, created_at)) as seen')->pluck('seen', 'tokenable_id');
        $logins = AuditLog::where('action', 'account.login')->whereIn('user_id', $team->modelKeys())
            ->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id');

        return response()->json([
            'team' => $team->map(fn (User $u) => [
                'id' => $u->id, 'username' => $u->username, 'email' => $u->email, 'role' => $u->role, 'suspended' => (bool) $u->suspended,
                'connected' => isset($seen[$u->id]) && Carbon::parse($seen[$u->id])->gt(now()->subMinutes(self::ACTIVE_MINUTES)),
                'last_login' => isset($logins[$u->id]) ? Carbon::parse($logins[$u->id]) : null,
            ]),
            'total' => $team->count(), 'page' => 1, 'pages' => 1,
        ]);
    }

    /** Le mot de passe choisi, ou créé ici s'il manque, est montré une seule fois. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN_.-]+$/u', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(config('maarifa.roles')))],
            'password' => ['nullable', ...array_slice(Guard::passwordRules((string) $request->input('username'), true), 1)],
        ]);
        $password = $data['password'] ?? Guard::temporaryPassword(true);
        $user = new User(['name' => $data['username'], 'username' => $data['username'], 'email' => $data['email'] ?? null, 'password' => $password, 'space' => 'expert', 'avatar_url' => 'paw']);
        $user->forceFill(['role' => $data['role']])->save();
        $request->attributes->set('audit.target', $user->username);
        $request->attributes->set('audit.changes', ['role' => [null, $user->role]]);

        return response()->json(['username' => $user->username, 'role' => $user->role, 'password' => $password], 201);
    }
}
