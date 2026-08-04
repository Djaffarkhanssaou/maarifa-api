<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->withCount(['questions' => fn ($q) => $q->where('is_active', true)])
            ->get();

        return response()->json(['categories' => $categories->map(fn ($c) => [
            'id' => $c->id, 'key' => $c->key, 'name' => $c->name, 'icon' => $c->icon,
            'color' => $c->color, 'description' => $c->description,
            'is_active' => (bool) $c->is_active,
            'questions_count' => $c->questions_count,
            'count' => $c->questions_count,
        ])]);
    }
}
