<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // ─── CONNEXION ───────────────────────────────────────────────
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string|min:4',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $request->login)
            ->orWhere('username', $request->login)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email/nom d\'utilisateur ou mot de passe incorrect',
            ], 401);
        }

        $user->tokens()->delete();
        $token = $user->createToken('maarifa-quiz')->plainTextToken;

        return response()->json([
            'success' => true,
            'token'   => $token,
            'user'    => $this->formatUser($user),
        ]);
    }

    // ─── INSCRIPTION ─────────────────────────────────────────────
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ], [
            'email.unique' => 'Cet email est déjà utilisé',
            'email.email'  => 'Email invalide',
            'password.min' => 'Le mot de passe doit faire au moins 6 caractères',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $username = strtolower(str_replace(' ', '_', $request->name));
        $base = $username;
        $suffix = 1;
        while (User::where('username', $username)->exists()) {
            $username = $base . $suffix++;
        }

        $user = User::create([
            'name'     => $request->name,
            'username' => $username,
            'email'    => strtolower($request->email),
            'password' => Hash::make($request->password),
            'role'     => 'user',
            'xp'       => 0,
            'xp_max'   => 1000,
            'level'    => 1,
            'coins'    => 100, // bonus de bienvenue
        ]);

        $token = $user->createToken('maarifa-quiz')->plainTextToken;

        return response()->json([
            'success' => true,
            'token'   => $token,
            'user'    => $this->formatUser($user),
            'message' => 'Compte créé avec succès !',
        ], 201);
    }

    // ─── INVITÉ ──────────────────────────────────────────────────
    public function guest(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => [
                'id' => 'guest_' . uniqid(),
                'username' => 'Invité',
                'email' => '',
                'role' => 'guest',
                'level' => 1, 'xp' => 0, 'xp_max' => 1000, 'coins' => 100,
                'victories' => 0, 'duels_played' => 0, 'duels_won' => 0,
                'max_serie' => 0, 'current_serie' => 0,
                'questions_answered' => 0, 'correct_answers' => 0,
                'current_streak' => 0, 'max_streak' => 0,
                'badges' => [], 'avatar_url' => null, 'frame' => null,
                'title' => null, 'country' => 'KM',
            ],
        ]);
    }

    // ─── DÉCONNEXION ─────────────────────────────────────────────
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true, 'message' => 'Déconnecté avec succès']);
    }

    // ─── MOI ─────────────────────────────────────────────────────
    public function me(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'user' => $this->formatUser($request->user())]);
    }

    // ─── FORMAT USER (aligné sur le schéma réel de la table users) ──
    private function formatUser(User $user): array
    {
        return [
            'id'                  => $user->id,
            'username'            => $user->username,
            'email'               => $user->email,
            'role'                => $user->role ?? 'user',
            'level'               => $user->level ?? 1,
            'xp'                  => $user->xp ?? 0,
            'xp_max'              => $user->xp_max ?? 1000,
            'coins'               => $user->coins ?? 0,
            'victories'           => $user->victories ?? 0,
            'duels_played'        => $user->duels_played ?? 0,
            'duels_won'           => $user->duels_won ?? 0,
            'max_serie'           => $user->max_serie ?? 0,
            'current_serie'       => $user->current_serie ?? 0,
            'questions_answered'  => $user->questions_answered ?? 0,
            'correct_answers'     => $user->correct_answers ?? 0,
            'current_streak'      => $user->current_streak ?? 0,
            'max_streak'          => $user->max_streak ?? 0,
            'badges'              => $user->badges ?? [],
            'avatar_url'          => $user->avatar_url,
            'frame'               => $user->frame,
            'title'               => $user->title,
            'country'             => $user->country ?? 'KM',
        ];
    }
}
