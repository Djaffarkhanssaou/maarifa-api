<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExamPaper;
use App\Models\User;
use App\Services\Guard;
use App\Services\NameFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    private const APP_DAYS = 180;

    private const ADMIN_HOURS = 12;

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN_.-]+$/u', 'unique:users,username', NameFilter::rule()],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => Guard::passwordRules((string) $request->input('username')),
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
        ]);

        if ($data['space'] !== 'expert') {
            unset($data['email']); // aucune adresse n'est conservée pour un enfant ou un adolescent
        }
        $user = User::create([...$data, 'name' => $data['username'], 'avatar_url' => 'paw'])->refresh();

        return $this->withToken($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string|max:255', 'admin' => 'boolean']);

        $user = $this->find($request, $data);
        if (! $user) {
            return response()->json(['message' => 'Pseudo ou mot de passe incorrect.'], 401);
        }
        if ($user->suspended) {
            return response()->json(['message' => 'Ce compte est suspendu.'], 403);
        }

        return $this->withToken($user, admin: ($data['admin'] ?? false) && $user->isStaff());
    }

    /** Le nouveau mot de passe ferme aussi les sessions ouvertes sur les autres appareils. */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current' => 'required|string|max:255',
            'password' => [...Guard::passwordRules($user->username, $user->isStaff()), 'different:current'],
        ]);
        if (! Guard::check($request, $user, $data['current'], $user->username)) {
            return response()->json(['message' => 'Le mot de passe actuel est incorrect.'], 422);
        }
        $user->update(['password' => $data['password']]);
        $user->tokens()->when($user->currentAccessToken()->id ?? null, fn ($q, $id) => $q->whereKeyNot($id))->delete();
        $this->audit($user, 'account.password');

        return response()->json(['message' => 'Mot de passe changé. Les autres appareils sont déconnectés.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request): JsonResponse
    {
        // La session d'un téléphone se prolonge tant que le jeu est utilisé.
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken && $token->name === User::APP_SESSION) {
            $token->forceFill(['expires_at' => now()->addDays(self::APP_DAYS)])->save();
        }

        // Copie notée que le joueur n'a pas encore ouverte.
        $graded = ExamPaper::with('exam')->where('user_id', $request->user()->id)->where('status', 'graded')->where('seen', false)->latest('graded_at')->first();

        return response()->json(['user' => $request->user()->toProfile(), 'graded' => $graded?->summary()]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => 'required|string|max:255']);
        $user = $request->user();
        if (! Guard::check($request, $user, $request->password, $user->username)) {
            return response()->json(['message' => 'Mot de passe incorrect.'], 422);
        }

        return $this->erase($user);
    }

    /** Suppression depuis la page web, sans l'application et même si le compte est suspendu. */
    public function destroyFromWeb(Request $request): JsonResponse
    {
        $user = $this->find($request, $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string|max:255']));

        return $user ? $this->erase($user) : response()->json(['message' => 'Pseudo ou mot de passe incorrect.'], 401);
    }

    private function find(Request $request, array $data): ?User
    {
        $user = User::where(str_contains($data['login'], '@') ? 'email' : 'username', $data['login'])->first();

        return Guard::check($request, $user, $data['password'], $data['login']) ? $user : null;
    }

    private function erase(User $user): JsonResponse
    {
        abort_if($user->role === 'admin' && User::where('role', 'admin')->count() === 1, 409, "Ce compte est le seul administrateur : donne d'abord ce rôle à quelqu'un d'autre.");
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Compte supprimé.']);
    }

    private function withToken(User $user, int $status = 200, bool $admin = false): JsonResponse
    {
        $user->tokens()->where('expires_at', '<', now())->delete();
        $token = $admin
            ? $user->createToken(User::ADMIN_SESSION, expiresAt: now()->addHours(self::ADMIN_HOURS))
            : $user->createToken(User::APP_SESSION, expiresAt: now()->addDays(self::APP_DAYS));
        if ($admin) {
            $this->audit($user, 'account.login');
        }

        return response()->json([
            'token' => $token->plainTextToken, 'user' => $user->toProfile(),
        ], $status);
    }

    /** Les connexions et changements de mot de passe de l'équipe apparaissent dans le journal. */
    private function audit(User $user, string $action): void
    {
        if ($user->isStaff()) {
            AuditLog::create(['user_id' => $user->id, 'username' => $user->username, 'action' => $action, 'target' => $user->username]);
        }
    }
}
