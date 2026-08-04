<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $query = Question::where('is_active', true);
        if ($request->category) $query->where('category', $request->category);
        if ($request->difficulty) $query->where('difficulty', $request->difficulty);
        $questions = $query->inRandomOrder()->take($request->limit ?? 10)->get();
        return response()->json(['questions' => $questions->map(fn($q) => $this->format($q))]);
    }

    public function daily()
    {
        mt_srand((int) date('Ymd'));
        $questions = Question::where('is_active', true)->inRandomOrder()->take(10)->get();
        return response()->json(['questions' => $questions->map(fn($q) => $this->format($q))]);
    }

    public function random(Request $request)
    {
        $questions = Question::where('is_active', true)->inRandomOrder()->take($request->limit ?? 5)->get();
        return response()->json(['questions' => $questions->map(fn($q) => $this->format($q))]);
    }

    public function categories()
    {
        $counts = Question::where('is_active', true)->selectRaw('category, count(*) as count')->groupBy('category')->get();
        return response()->json(['categories' => $counts]);
    }

    public function show($id)
    {
        $q = Question::findOrFail($id);
        return response()->json(['question' => $this->format($q)]);
    }

    private function format(Question $q): array
    {
        return [
            'id' => $q->id, 'text' => $q->text, 'options' => $q->options,
            'correct_index' => $q->correct_index, 'explanation' => $q->explanation,
            'category' => $q->category, 'difficulty' => $q->difficulty,
            'is_piege' => $q->is_piege, 'image_url' => $q->image_url,
        ];
    }
}
