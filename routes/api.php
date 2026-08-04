<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\LeaderboardController;
use App\Http\Controllers\Api\DuelController;
use App\Http\Controllers\Api\AcademyController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RewardController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\BadgeController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TournamentController;

Route::prefix('auth')->group(function () {
    Route::post('register',[AuthController::class,'register']);
    Route::post('login',   [AuthController::class,'login']);
    Route::post('guest',   [AuthController::class,'guest']);
});

// Route d'authentification Pusher/Reverb pour les canaux privés.
// Doit être accessible par les utilisateurs authentifiés Sanctum.
Route::middleware('auth:sanctum')->post('/broadcasting/auth', function(\Illuminate\Http\Request $request) {
    return \Illuminate\Support\Facades\Broadcast::auth($request);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout',[AuthController::class,'logout']);
        Route::get('me',    [AuthController::class,'me']);
    });
    Route::prefix('user')->group(function () {
        Route::put('profile',     [UserController::class,'updateProfile']);
        Route::get('stats',       [UserController::class,'stats']);
        Route::get('badges',      [UserController::class,'badges']);
        Route::get('history',     [UserController::class,'history']);
        Route::get('achievements',[UserController::class,'achievements']);
    });
    Route::get('categories',[CategoryController::class,'index']);
    Route::prefix('badges')->group(function () {
        Route::get('/',     [BadgeController::class,'index']);
        Route::get('mine',  [BadgeController::class,'userBadges']);
        Route::post('check',[BadgeController::class,'checkAndAward']);
    });
    Route::prefix('notifications')->group(function () {
        Route::get('/',            [NotificationController::class,'index']);
        Route::post('{id}/read',   [NotificationController::class,'markRead']);
        Route::post('read-all',    [NotificationController::class,'markAllRead']);
        Route::get('unread-count', [NotificationController::class,'unreadCount']);
    });
    Route::prefix('questions')->group(function () {
        Route::get('/',         [QuestionController::class,'index']);
        Route::get('daily',     [QuestionController::class,'daily']);
        Route::get('random',    [QuestionController::class,'random']);
        Route::get('categories',[QuestionController::class,'categories']);
        Route::get('{id}',      [QuestionController::class,'show']);
    });
    Route::prefix('game')->group(function () {
        Route::post('save-result',   [GameController::class,'saveResult']);
        Route::get('daily-progress', [GameController::class,'dailyProgress']);
        Route::post('complete-daily',[GameController::class,'completeDailyChallenge']);
    });
    Route::prefix('leaderboard')->group(function () {
        Route::get('global',  [LeaderboardController::class,'global']);
        Route::get('friends', [LeaderboardController::class,'friends']);
        Route::get('country', [LeaderboardController::class,'country']);
        Route::get('seasonal',[LeaderboardController::class,'seasonal']);
    });
    Route::prefix('duels')->group(function () {
        Route::post('find',       [DuelController::class,'find']);
        Route::post('create',     [DuelController::class,'create']);
        Route::post('join',       [DuelController::class,'join']);
        Route::post('{id}/answer',[DuelController::class,'submitAnswer']);
        Route::post('{id}/end',   [DuelController::class,'end']);
        Route::get('history',     [DuelController::class,'history']);
    });
    Route::prefix('tournaments')->group(function () {
        Route::get('/',                [TournamentController::class,'index']);
        Route::post('{id}/join',       [TournamentController::class,'join']);
        Route::get('{id}/leaderboard', [TournamentController::class,'leaderboard']);
    });
    Route::prefix('academy')->group(function () {
        Route::get('courses',               [AcademyController::class,'courses']);
        Route::get('courses/{id}/lessons',  [AcademyController::class,'lessons']);
        Route::post('lessons/{id}/complete',[AcademyController::class,'complete']);
        Route::get('progress',              [AcademyController::class,'progress']);
    });
    Route::prefix('shop')->group(function () {
        Route::get('items',    [ShopController::class,'items']);
        Route::post('buy',     [ShopController::class,'buy']);
        Route::get('inventory',[ShopController::class,'inventory']);
    });
    Route::prefix('rewards')->group(function () {
        Route::get('daily',       [RewardController::class,'daily']);
        Route::post('daily/claim',[RewardController::class,'claimDaily']);
        Route::post('wheel/spin', [RewardController::class,'spinWheel']);
        Route::get('seasonal',    [RewardController::class,'seasonal']);
    });
    Route::prefix('friends')->group(function () {
        Route::get('/',      [UserController::class,'friends']);
        Route::post('add',   [UserController::class,'addFriend']);
        Route::delete('{id}',[UserController::class,'removeFriend']);
        Route::get('search', [UserController::class,'searchUsers']);
        Route::get('online', [UserController::class,'onlineFriends']);
    });
    Route::prefix('messages')->group(function () {
        Route::get('conversations',               [MessageController::class,'conversations']);
        Route::post('start/{userId}',             [MessageController::class,'startWith']);
        Route::get('{conversationId}',            [MessageController::class,'show']);
        Route::post('{conversationId}/send',      [MessageController::class,'send']);
        Route::post('{conversationId}/duel-invite',[MessageController::class,'sendDuelInvite']);
    });
    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('stats',             [AdminController::class,'stats']);
        Route::get('questions',         [AdminController::class,'listQuestions']);
        Route::post('questions',        [AdminController::class,'createQuestion']);
        Route::put('questions/{id}',    [AdminController::class,'updateQuestion']);
        Route::delete('questions/{id}', [AdminController::class,'deleteQuestion']);
        Route::get('categories',        [AdminController::class,'listCategories']);
        Route::post('categories',       [AdminController::class,'createCategory']);
        Route::put('categories/{id}',   [AdminController::class,'updateCategory']);
        Route::delete('categories/{id}',[AdminController::class,'deleteCategory']);
        Route::get('users',             [AdminController::class,'listUsers']);
        Route::put('users/{id}/role',   [AdminController::class,'updateUserRole']);
        Route::post('users/{id}/suspend',[AdminController::class,'suspendUser']);
        Route::post('notifications/broadcast',[AdminController::class,'broadcastNotification']);
        Route::post('tournaments',      [TournamentController::class,'store']);
        Route::put('tournaments/{id}',  [TournamentController::class,'update']);
        Route::delete('tournaments/{id}',[TournamentController::class,'destroy']);
    });
});
