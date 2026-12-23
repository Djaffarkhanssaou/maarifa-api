<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'Maarifa Quiz API',
        'status' => 'running',
    ]);
});

Route::get('admin', [PageController::class, 'admin']);
Route::get('admin/index.html', [PageController::class, 'admin']);
Route::get('confidentialite', [PageController::class, 'privacy']);
Route::get('supprimer-mon-compte', [PageController::class, 'deleteAccount']);
