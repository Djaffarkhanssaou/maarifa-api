<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuestionReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Leçons, annonces et questions signalées. */
class AdminContentController extends Controller
{
    public function reports(): JsonResponse
    {
        $page = Question::whereIn('id', QuestionReport::where('resolved', false)->select('question_id'))
            ->withCount(['reports as reports_count' => fn ($q) => $q->where('resolved', false)])
            ->with(['reports' => fn ($q) => $q->where('resolved', false)->latest('id')])
            ->orderByDesc('reports_count')->orderBy('id')->paginate(20);

        return response()->json([
            'reports' => collect($page->items())->map(fn (Question $q) => [
                'question' => $q->withoutRelations(), 'count' => $q->reports_count,
                'reasons' => $q->reports->countBy('reason'), 'last' => $q->reports->first()->created_at,
            ]),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    public function resolveReports(Question $question): JsonResponse
    {
        return response()->json(['resolved' => $question->reports()->where('resolved', false)->update(['resolved' => true])]);
    }

    public function lessons(Request $request): JsonResponse
    {
        $page = Lesson::when($request->input('theme'), fn ($q, $theme) => $q->where('theme', $theme))->latest('id')->paginate(20);

        return response()->json(['lessons' => $page->items(), 'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage()]);
    }

    public function createLesson(Request $request): JsonResponse
    {
        return response()->json(['lesson' => Lesson::create($this->lessonData($request))], 201);
    }

    public function updateLesson(Request $request, Lesson $lesson): JsonResponse
    {
        $lesson->update($this->lessonData($request));

        return response()->json(['lesson' => $lesson]);
    }

    public function deleteLesson(Lesson $lesson): JsonResponse
    {
        abort_if($lesson->code !== null, 409, "Cette fiche est livrée avec l'application : désactive-la au lieu de la supprimer.");
        $lesson->delete();

        return response()->json(['deleted' => true]);
    }

    public function announcements(): JsonResponse
    {
        $page = Announcement::latest('id')->paginate(20);

        return response()->json([
            'announcements' => collect($page->items())->map(fn (Announcement $a) => $a->toArray() + [
                'visible' => $a->is_active && ($a->ends_on === null || $a->ends_on->gte(today())),
            ]),
            'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(),
        ]);
    }

    public function createAnnouncement(Request $request): JsonResponse
    {
        return response()->json(['announcement' => Announcement::create($this->announcementData($request))], 201);
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): JsonResponse
    {
        $announcement->update($this->announcementData($request));

        return response()->json(['announcement' => $announcement]);
    }

    public function deleteAnnouncement(Announcement $announcement): JsonResponse
    {
        $announcement->delete();

        return response()->json(['deleted' => true]);
    }

    private function lessonData(Request $request): array
    {
        return $request->validate([
            'space' => ['nullable', Rule::in(config('maarifa.spaces'))],
            'theme' => ['required', Rule::in([...config('maarifa.categories'), 'culture'])],
            'title' => 'required|string|max:80',
            'body' => 'required|string|max:3000',
            'points' => 'required|array|list|min:1|max:6',
            'points.*' => 'required|string|max:120',
            'is_active' => 'required|boolean',
        ], ['points.required' => 'Ajoute au moins un point à retenir.', 'points.max' => 'Pas plus de 6 points à retenir.', 'points.*.max' => 'Un point dépasse 120 caractères.']);
    }

    private function announcementData(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:60',
            'body' => 'required|string|max:300',
            'space' => ['nullable', Rule::in(config('maarifa.spaces'))],
            'ends_on' => 'nullable|date_format:Y-m-d',
            'is_active' => 'required|boolean',
        ]);
    }
}
