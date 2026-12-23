<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NameFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN_.-]+$/u', 'unique:users,username', NameFilter::rule()],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:72'],
            'space' => ['required', Rule::in(config('maarifa.spaces'))],
        ]);

        $user = User::create([...$data, 'name' => $data['username'], 'avatar_url' => 'paw'])->refresh();

        return $this->withToken($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['login' => 'required|string', 'password' => 'required|string']);

        $field = str_contains($data['login'], '@') ? 'email' : 'username';
        $user = User::where($field, $data['login'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Pseudo ou mot de passe incorrect.'], 401);
        }
        if ($user->suspended) {
            return response()->json(['message' => 'Ce compte est suspendu.'], 403);
        }

        return $this->withToken($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toProfile()]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => 'required|string']);
        $user = $request->user();
        if (! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Mot de passe incorrect.'], 422);
        }
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Compte supprimé.']);
    }

    private function withToken(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('maarifa-app')->plainTextToken, 'user' => $user->toProfile(),
        ], $status);
    }
}
