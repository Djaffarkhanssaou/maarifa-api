<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    private static array $items = [
        ['id' => 'hint',    'name' => 'Indice',           'description' => 'Élimine une mauvaise réponse', 'price' => 100],
        ['id' => 'time10',  'name' => 'Temps +10s',       'description' => 'Ajoute 10 secondes',           'price' => 150],
        ['id' => 'doublexp','name' => 'Double XP',        'description' => 'Double tes XP une partie',      'price' => 200],
        ['id' => 'noads',   'name' => 'Suppr. publicité', 'description' => 'Sans publicité',                'price' => 500],
    ];

    public function items()
    {
        return response()->json(['items' => self::$items]);
    }

    public function buy(Request $request)
    {
        $request->validate(['item_id' => 'required|string']);
        $item = collect(self::$items)->firstWhere('id', $request->item_id);
        if (!$item) return response()->json(['message' => 'Article introuvable'], 404);

        $user = $request->user();
        if ($user->coins < $item['price']) return response()->json(['message' => 'Pas assez de pièces'], 422);

        $user->coins -= $item['price'];
        $user->save();
        return response()->json(['bought' => true, 'coins_remaining' => $user->coins]);
    }

    public function inventory(Request $request)
    {
        return response()->json(['inventory' => []]);
    }
}
