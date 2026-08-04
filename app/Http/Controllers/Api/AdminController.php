<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\User;
use App\Models\Category;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function stats()
    {
        return response()->json([
            'total_questions'  => Question::count(),
            'active_questions' => Question::where('is_active', true)->count(),
            'total_users'      => User::count(),
            'total_categories' => Category::count(),
        ]);
    }

    // ───────────────────────── CATÉGORIES ─────────────────────────
    public function listCategories()
    {
        $categories = Category::withCount('questions')->orderBy('sort_order')->get();
        return response()->json(['categories' => $categories]);
    }

    public function createCategory(Request $request)
    {
        $data = $request->validate([
            'key'         => 'required|string|max:40|unique:categories,key|regex:/^[a-z0-9_]+$/',
            'name'        => 'required|string|max:80',
            'icon'        => 'nullable|string|max:40',
            'color'       => 'nullable|string|max:9',
            'description' => 'nullable|string|max:255',
        ]);
        $data['icon'] = $data['icon'] ?? 'book';
        $data['is_active'] = true;
        $data['sort_order'] = (Category::max('sort_order') ?? 0) + 1;
        $category = Category::create($data);
        return response()->json(['category' => $category], 201);
    }

    public function updateCategory(Request $request, $id)
    {
        $category = Category::findOrFail($id);
        $data = $request->validate([
            'name'        => 'sometimes|string|max:80',
            'icon'        => 'sometimes|string|max:40',
            'color'       => 'nullable|string|max:9',
            'description' => 'nullable|string|max:255',
            'is_active'   => 'sometimes|boolean',
        ]);
        $category->update($data);
        return response()->json(['category' => $category]);
    }

    public function deleteCategory($id)
    {
        $category = Category::findOrFail($id);
        if ($category->questions()->exists()) {
            return response()->json(['message' => 'Impossible de supprimer : des questions utilisent encore cette catégorie.'], 422);
        }
        $category->delete();
        return response()->json(['deleted' => true]);
    }

    public function listQuestions(Request $request)
    {
        $query = Question::query();
        if ($request->search) {
            $query->where('text', 'like', '%' . $request->search . '%');
        }
        $questions = $query->latest()->paginate(20);
        return response()->json([
            'questions' => $questions->items(),
            'total'     => $questions->total(),
            'page'      => $questions->currentPage(),
        ]);
    }

    public function createQuestion(Request $request)
    {
        $data = $request->validate([
            'text'          => 'required|string',
            'options'       => 'required|array|min:2|max:4',
            'options.*'     => 'required|string',
            'correct_index' => 'required|integer|min:0',
            'explanation'   => 'nullable|string',
            'category'      => 'required|string',
            'difficulty'    => 'required|in:debutant,confirme,expert,maitre',
            'is_piege'      => 'boolean',
        ]);
        $data['is_active'] = true;
        $question = Question::create($data);
        return response()->json(['question' => $question], 201);
    }

    public function updateQuestion(Request $request, $id)
    {
        $question = Question::findOrFail($id);
        $data = $request->validate([
            'text'          => 'sometimes|string',
            'options'       => 'sometimes|array|min:2|max:4',
            'options.*'     => 'required_with:options|string',
            'correct_index' => 'sometimes|integer|min:0',
            'explanation'   => 'nullable|string',
            'category'      => 'sometimes|string',
            'difficulty'    => 'sometimes|in:debutant,confirme,expert,maitre',
            'is_piege'      => 'sometimes|boolean',
            'is_active'     => 'sometimes|boolean',
        ]);
        $question->update($data);
        return response()->json(['question' => $question]);
    }

    public function deleteQuestion($id)
    {
        Question::findOrFail($id)->delete();
        return response()->json(['deleted' => true]);
    }

    public function listUsers(Request $request)
    {
        $users = User::orderByDesc('xp')->paginate(20);
        return response()->json([
            'users' => collect($users->items())->map(fn($u) => [
                'id' => $u->id, 'username' => $u->username, 'email' => $u->email,
                'role' => $u->role, 'level' => $u->level, 'xp' => $u->xp,
                'avatar_index' => $u->avatar_url ?? '0', 'suspended' => $u->suspended ?? false,
            ]),
            'total' => $users->total(),
        ]);
    }

    public function updateUserRole(Request $request, $id)
    {
        $request->validate(['role' => 'required|in:user,admin']);
        User::findOrFail($id)->update(['role' => $request->role]);
        return response()->json(['updated' => true]);
    }

    public function suspendUser($id)
    {
        User::findOrFail($id)->update(['suspended' => true]);
        return response()->json(['suspended' => true]);
    }

    // ───────────────────────── NOTIFICATIONS BROADCAST ─────────────────────────
    public function broadcastNotification(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'title'   => 'required|string|max:80',
            'body'    => 'required|string|max:200',
            'type'    => 'sometimes|in:info,badge,duel,update,reward',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($data['user_id'] ?? null) {
            \App\Models\Notification::create([
                'user_id' => $data['user_id'],
                'type'    => $data['type'] ?? 'info',
                'title'   => $data['title'],
                'body'    => $data['body'],
            ]);
            $count = 1;
        } else {
            $users = \App\Models\User::where('role','user')->get();
            foreach ($users as $user) {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'type'    => $data['type'] ?? 'info',
                    'title'   => $data['title'],
                    'body'    => $data['body'],
                ]);
            }
            $count = $users->count();
        }

        return response()->json(['sent' => true, 'count' => $count]);
    }
}
