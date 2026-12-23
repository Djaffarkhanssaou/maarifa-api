<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\GameSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['settings' => GameSettings::current(), 'defaults' => GameSettings::defaults()]);
    }

    public function update(Request $request): JsonResponse
    {
        $rules = [
            'contact_email' => 'sometimes|nullable|email|max:100',
            'disabled_games' => 'sometimes|array|list',
            'disabled_games.*' => ['distinct', Rule::in(config('maarifa.games'))],
            'seconds' => 'sometimes|array:kids,junior,expert|size:3',
            'seconds.*' => 'required|integer|min:10|max:120',
            'seconds_per_question' => 'sometimes|integer|min:10|max:60',
            'xp_per_correct' => 'sometimes|integer|min:1|max:100',
            'xp_perfect_bonus' => 'sometimes|integer|min:0|max:500',
            'coins_per_correct' => 'sometimes|integer|min:0|max:50',
            'duel_win_xp' => 'sometimes|integer|min:0|max:500',
            'duel_win_coins' => 'sometimes|integer|min:0|max:500',
            'shop' => ['sometimes', 'array:'.implode(',', array_keys(config('maarifa.shop'))), 'size:'.count(config('maarifa.shop'))],
            'shop.*' => 'required|integer|min:1|max:100000',
            'banned_words' => 'sometimes|array|list|max:300',
            'banned_words.*' => ['string', 'max:30', 'regex:/^[\pL]{3,}$/u'],
        ];
        $data = $request->validate($rules, ['banned_words.*.regex' => 'Un mot interdit compte au moins 3 lettres, sans espace ni chiffre.']);
        $before = GameSettings::current();
        array_walk_recursive($data, function (&$value) {
            $value = is_numeric($value) ? (int) $value : $value;
        });
        GameSettings::save($data);
        $request->attributes->set('audit.target', 'Réglages du jeu');
        $request->attributes->set('audit.changes', collect(GameSettings::current())
            ->filter(fn ($value, $key) => $value != $before[$key])->map(fn ($value, $key) => [$before[$key], $value])->all());

        return $this->show();
    }

    public function logs(Request $request): JsonResponse
    {
        $page = AuditLog::when($request->input('username'), fn ($q, $name) => $q->where('username', $name))
            ->when($request->input('type'), fn ($q, $type) => $q->where('action', 'like', addcslashes($type, '%_').'.%'))
            ->latest('id')->paginate(30);

        return response()->json([
            'logs' => $page->items(), 'authors' => AuditLog::distinct()->orderBy('username')->pluck('username'),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }
}
