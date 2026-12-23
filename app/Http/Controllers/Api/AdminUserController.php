<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameResult;
use App\Models\PlayerReport;
use App\Models\User;
use App\Services\Guard;
use App\Services\NameFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => 'nullable|string|max:100']);
        $page = User::query()
            ->when($request->input('search'), fn ($q, $text) => $q->where(fn ($w) => $w->whereLike('username', "%$text%")->orWhereLike('email', "%$text%")))
            ->when($request->input('space'), fn ($q, $space) => $q->where('space', $space))
            ->when($request->input('status') === 'suspended', fn ($q) => $q->where('suspended', true))
            ->when($request->input('status') === 'staff', fn ($q) => $q->whereIn('role', array_keys(config('maarifa.roles'))))
            ->when($request->input('status') === 'reported', fn ($q) => $q->whereIn('id', PlayerReport::where('resolved', false)->select('player_id')))
            ->when($request->input('status') === 'flagged', fn ($q) => $q->whereIn('id', User::where('role', 'user')->get(['id', 'username'])
                ->filter(fn (User $u) => NameFilter::refuses($u->username))->take(500)->pluck('id')))
            ->latest('id')->paginate(20);

        return response()->json([
            'users' => collect($page->items())->map(fn (User $u) => $this->present($u)),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'user' => $this->present($user) + ['reports' => PlayerReport::where(['player_id' => $user->id, 'resolved' => false])->pluck('reason')->countBy()],
            'history' => GameResult::where('user_id', $user->id)->latest('id')->take(20)->get(['id', 'mode', 'score', 'total', 'xp_gained', 'created_at']),
        ]);
    }

    public function role(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(['user', ...array_keys(config('maarifa.roles'))])]]);
        $this->refuseSelf($request, $user);
        $user->forceFill($data)->save();

        return response()->json(['user' => $this->present($user)]);
    }

    public function suspend(Request $request, User $user): JsonResponse
    {
        $this->refuseSelf($request, $user);
        $user->forceFill(['suspended' => ! $user->suspended])->save();
        $user->tokens()->delete(); // un compte suspendu perd aussitôt ses sessions

        return response()->json(['user' => $this->present($user)]);
    }

    /** Un enfant sans e-mail ne peut pas récupérer son compte seul : l'administrateur lui donne un mot de passe provisoire. */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $this->refuseSelf($request, $user);
        $data = $request->validate(['password' => ['nullable', ...array_slice(Guard::passwordRules($user->username, $user->isStaff()), 1)]]);
        $password = $data['password'] ?? Guard::temporaryPassword($user->isStaff());
        $user->update(['password' => $password]);
        $user->tokens()->delete();

        return response()->json(['password' => $password]);
    }

    /** Corrections demandées par un joueur ou un parent. */
    public function update(Request $request, User $user): JsonResponse
    {
        $this->refuseSelf($request, $user);
        $data = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN_.-]+$/u', Rule::unique('users')->ignore($user),
                ...($user->isStaff() ? [] : [NameFilter::rule()])],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'space' => ['sometimes', 'required', Rule::in(config('maarifa.spaces'))],
            'online_play' => 'sometimes|required|boolean',
        ], ['username.unique' => 'Ce pseudo est déjà pris.', 'username.regex' => 'Le pseudo contient un caractère interdit.']);
        if (($data['space'] ?? $user->space) !== 'expert') {
            $data['email'] = null; // aucune adresse n'est conservée pour un enfant ou un adolescent
        }
        $user->update($data + (isset($data['username']) ? ['name' => $data['username']] : []));

        return response()->json(['user' => $this->present($user)]);
    }

    /** Suppression définitive, par exemple à la demande d'un parent. */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->refuseSelf($request, $user);
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Compte supprimé.']);
    }

    public function resolveReports(User $user): JsonResponse
    {
        return response()->json(['resolved' => PlayerReport::where(['player_id' => $user->id, 'resolved' => false])->update(['resolved' => true])]);
    }

    private function refuseSelf(Request $request, User $user): void
    {
        abort_if($user->isStaff() && ! $request->user()->may('system'), 403, "Seul un administrateur peut agir sur un compte de l'équipe.");
        abort_if($request->user()->is($user), 409, 'Tu ne peux pas faire cette action sur ton propre compte.');
    }

    private function present(User $user): array
    {
        return $user->toProfile() + [
            'flagged' => $user->role === 'user' && NameFilter::refuses($user->username),
            'email' => $user->email, 'suspended' => (bool) $user->suspended, 'created_at' => $user->created_at,
        ];
    }
}
