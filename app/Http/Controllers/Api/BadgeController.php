<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BadgeController extends Controller
{
    private static array $all = [
        ['id' => 'debutant',    'name' => 'Débutant',    'description' => 'Réponds à 10 questions',   'required_count' => 10],
        ['id' => 'connaisseur', 'name' => 'Connaisseur', 'description' => 'Réponds à 100 questions',  'required_count' => 100],
        ['id' => 'expert',      'name' => 'Expert',      'description' => 'Réponds à 500 questions',  'required_count' => 500],
        ['id' => 'maitre',      'name' => 'Maître',      'description' => 'Réponds à 1000 questions', 'required_count' => 1000],
        ['id' => 'assidu',      'name' => 'Assidu',      'description' => '7 jours consécutifs',      'required_count' => 7],
        ['id' => 'dueliste',    'name' => 'Dueliste',    'description' => 'Gagne 10 duels',           'required_count' => 10],
        ['id' => 'invincible',  'name' => 'Invincible',  'description' => 'Gagne 50 duels',           'required_count' => 50],
        ['id' => 'geographe',   'name' => 'Géographe',   'description' => '100% en géographie',       'required_count' => 1],
        ['id' => 'historien',   'name' => 'Historien',   'description' => '100% en histoire',         'required_count' => 1],
        ['id' => 'culturel',    'name' => 'Culturel',    'description' => '100% en culture',          'required_count' => 1],
    ];

    public function index(): JsonResponse
    {
        return response()->json(['badges' => self::$all]);
    }

    public function userBadges(Request $request): JsonResponse
    {
        $badges = $request->user()->badges ?? [];
        return response()->json(['badges' => $badges]);
    }

    public function checkAndAward(Request $request): JsonResponse
    {
        $user = $request->user();
        $badges = $user->badges ?? [];
        $q = $user->questions_answered ?? 0;
        $newBadges = [];

        foreach (self::$all as $b) {
            if (!in_array($b['id'], $badges) && $q >= $b['required_count']) {
                $badges[] = $b['id'];
                $newBadges[] = $b['name'];
            }
        }

        if (!empty($newBadges)) {
            $user->update(['badges' => $badges]);
        }

        return response()->json(['success' => true, 'new_badges' => $newBadges, 'all_badges' => $badges]);
    }
}
