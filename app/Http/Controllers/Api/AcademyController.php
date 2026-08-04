<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class AcademyController extends Controller
{
    /**
     * Les "cours" de l'Académie correspondent désormais aux catégories réelles
     * (table categories), donc toute catégorie créée par l'admin — Art, Mots
     * comoriens, etc. — apparaît automatiquement ici.
     */
    public function courses(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->withCount(['questions' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return response()->json(['courses' => $categories->map(fn ($c) => [
            'id' => $c->id, 'key' => $c->key,
            'name' => $c->name,   // clé attendue par Flutter
            'title' => $c->name,  // alias pour compatibilité
            'icon' => $c->icon,
            'lesson_count' => $c->questions_count,
            'progress' => 0,
        ])]);
    }

    /**
     * Génère des "leçons" à partir des questions de la catégorie : chaque
     * leçon reprend la question comme support d'apprentissage avec son
     * explication, en attendant un vrai éditeur de contenu pédagogique.
     */
    public function lessons(Request $request, $categoryId)
    {
        $category = Category::findOrFail($categoryId);
        $questions = $category->questions()->where('is_active', true)->orderBy('id')->get();

        $lessons = $questions->map(fn ($q, $i) => [
            'id' => $q->id,
            'title' => $q->text,
            'summary' => $q->explanation ?: 'Découvre la réponse à cette question.',
            'key_points' => [$q->options[$q->correct_index] ?? ''],
            'completed' => false,
            'locked' => false,
        ]);

        return response()->json(['lessons' => $lessons]);
    }

    public function complete(Request $request, $lessonId)
    {
        $user = $request->user();
        $user->xp    += 50;
        $user->coins += 20;
        $user->save();
        return response()->json(['xp_gained' => 50, 'coins_gained' => 20]);
    }

    public function progress(Request $request)
    {
        return $this->courses($request);
    }
}
