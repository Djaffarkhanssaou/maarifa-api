<?php

use App\Http\Controllers\Api\AdminContentController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminExamController;
use App\Http\Controllers\Api\AdminQuestionController;
use App\Http\Controllers\Api\AdminSettingsController;
use App\Http\Controllers\Api\AdminTeamController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChallengeController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\DuelController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\LeaderboardController;
use App\Http\Controllers\Api\PlayerReportController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QuestionController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('login', [AuthController::class, 'login']);
});

Route::post('account/delete', [AuthController::class, 'destroyFromWeb'])->middleware('throttle:auth');
Route::get('questions/bank', [QuestionController::class, 'bank'])->middleware('throttle:api');
Route::get('content', [ContentController::class, 'index'])->middleware('throttle:api');
Route::post('reports', [ContentController::class, 'report'])->middleware('throttle:reports');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::delete('me', [AuthController::class, 'destroy']);
    Route::post('me/password', [AuthController::class, 'changePassword']);
    Route::patch('me', [ProfileController::class, 'update']);
    Route::get('me/history', [ProfileController::class, 'history']);
    Route::post('me/reward', [ProfileController::class, 'claimReward']);
    Route::post('me/avatars', [ProfileController::class, 'buyAvatar']);

    Route::post('players/report', [PlayerReportController::class, 'store'])->middleware('throttle:reports');

    // L'espace du compte est vérifié sur toutes les routes de jeu.
    Route::middleware('space')->group(function () {
        Route::post('results', [ProfileController::class, 'saveResult'])->middleware('throttle:results');
        Route::get('daily', [ChallengeController::class, 'daily']);
        Route::get('challenges/{challenge:code}', [ChallengeController::class, 'show']);
        Route::post('challenges/{challenge:code}/start', [ChallengeController::class, 'start']);
        Route::post('challenges/{challenge:code}/answer', [ChallengeController::class, 'answer']);

        // Réservé aux comptes dont le jeu avec les autres est autorisé.
        Route::middleware('online')->group(function () {
            Route::get('leaderboard', [LeaderboardController::class, 'index']);
            Route::get('tournaments', [ChallengeController::class, 'tournaments']);
            Route::post('tournaments', [ChallengeController::class, 'createTournament']);
            Route::post('tournaments/join', [ChallengeController::class, 'joinTournament']);
            Route::post('duels', [DuelController::class, 'create']);
            Route::post('duels/find', [DuelController::class, 'find']);
            Route::post('duels/join', [DuelController::class, 'join']);
            Route::get('duels/{duel:code}', [DuelController::class, 'show']);
            Route::get('duels/{duel:code}/questions', [DuelController::class, 'questions']);
            Route::post('duels/{duel:code}/answer', [DuelController::class, 'answer']);
            Route::post('duels/{duel:code}/leave', [DuelController::class, 'leave']);
        });

        // Examen écrit de création de sites web : espace Expert seulement.
        Route::prefix('exam')->middleware('space:expert')->group(function () {
            Route::get('/', [ExamController::class, 'index']);
            Route::post('start', [ExamController::class, 'start'])->middleware('throttle:results');
            Route::get('papers/{paper}', [ExamController::class, 'show']);
            Route::post('papers/{paper}/submit', [ExamController::class, 'submit'])->middleware('throttle:results');
            Route::middleware('online')->group(function () {
                Route::post('groups', [ExamController::class, 'createGroup'])->middleware('throttle:results');
                Route::post('groups/join', [ExamController::class, 'joinGroup'])->middleware('throttle:results');
                Route::get('groups/{exam:code}', [ExamController::class, 'showGroup']);
            });
        });
    });

    Route::prefix('admin')->middleware(['admin', 'audit'])->group(function () {
        Route::get('me', [AdminController::class, 'me']);
        Route::get('stats', [AdminController::class, 'stats']);

        Route::middleware('admin:questions')->group(function () {
            Route::get('questions', [AdminQuestionController::class, 'index']);
            Route::get('questions/export', [AdminQuestionController::class, 'export']);
            Route::post('questions/import', [AdminQuestionController::class, 'import'])->name('question.import');
            Route::post('questions', [AdminQuestionController::class, 'store'])->name('question.create');
            Route::put('questions/{question}', [AdminQuestionController::class, 'update'])->name('question.update');
            Route::delete('questions/{question}', [AdminQuestionController::class, 'destroy'])->name('question.delete');
        });
        Route::middleware('admin:reports')->group(function () {
            Route::get('reports', [AdminContentController::class, 'reports']);
            Route::post('reports/{question}/resolve', [AdminContentController::class, 'resolveReports'])->name('report.resolve');
        });
        Route::middleware('admin:lessons')->group(function () {
            Route::get('lessons', [AdminContentController::class, 'lessons']);
            Route::post('lessons', [AdminContentController::class, 'createLesson'])->name('lesson.create');
            Route::put('lessons/{lesson}', [AdminContentController::class, 'updateLesson'])->name('lesson.update');
            Route::delete('lessons/{lesson}', [AdminContentController::class, 'deleteLesson'])->name('lesson.delete');
        });
        Route::middleware('admin:announcements')->group(function () {
            Route::get('announcements', [AdminContentController::class, 'announcements']);
            Route::post('announcements', [AdminContentController::class, 'createAnnouncement'])->name('announcement.create');
            Route::put('announcements/{announcement}', [AdminContentController::class, 'updateAnnouncement'])->name('announcement.update');
            Route::delete('announcements/{announcement}', [AdminContentController::class, 'deleteAnnouncement'])->name('announcement.delete');
        });
        Route::middleware('admin:users')->group(function () {
            Route::get('users', [AdminUserController::class, 'index']);
            Route::get('users/{user}', [AdminUserController::class, 'show']);
            Route::post('users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('user.suspend');
            Route::post('users/{user}/reports/resolve', [AdminUserController::class, 'resolveReports'])->name('user.report');
            Route::patch('users/{user}', [AdminUserController::class, 'update'])->name('user.update');
            Route::post('users/{user}/password', [AdminUserController::class, 'resetPassword'])->name('user.password');
        });
        Route::middleware('admin:competitions')->group(function () {
            Route::get('challenges', [AdminController::class, 'challenges']);
            Route::post('challenges', [AdminController::class, 'createTournament'])->name('tournament.create');
            Route::get('challenges/{challenge}', [AdminController::class, 'challenge']);
            Route::patch('challenges/{challenge}', [AdminController::class, 'renameTournament'])->name('tournament.rename');
            Route::post('challenges/{challenge}/close', [AdminController::class, 'closeTournament'])->name('tournament.close');
            Route::get('duels', [AdminController::class, 'duels']);
        });
        // Aucun autre rôle n'a ce droit : seul l'administrateur note les copies.
        Route::middleware('admin:exams')->group(function () {
            Route::get('papers', [AdminExamController::class, 'papers']);
            Route::get('papers/{paper}', [AdminExamController::class, 'paper']);
            Route::post('papers/{paper}/grade', [AdminExamController::class, 'grade'])->name('paper.grade');
            Route::get('exams', [AdminExamController::class, 'exams']);
            Route::post('exams', [AdminExamController::class, 'createExam'])->name('exam.create');
            Route::patch('exams/{exam}', [AdminExamController::class, 'renameExam'])->name('exam.rename');
        });
        // Réservé au rôle « admin », seul à posséder tous les droits.
        Route::middleware('admin:system')->group(function () {
            Route::get('team', [AdminTeamController::class, 'index']);
            Route::post('team', [AdminTeamController::class, 'store'])->name('user.create');
            Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('user.delete');
            Route::put('users/{user}/role', [AdminUserController::class, 'role'])->name('user.role');
            Route::get('settings', [AdminSettingsController::class, 'show']);
            Route::put('settings', [AdminSettingsController::class, 'update'])->name('settings.update');
            Route::get('logs', [AdminSettingsController::class, 'logs']);
        });
    });
});
