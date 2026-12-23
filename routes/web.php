<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'Maarifa Quiz API',
        'status' => 'running',
        'version' => '1.0.0',
        'docs' => 'Voir routes/api.php pour la liste complète des endpoints',
    ]);
});

Route::get('confidentialite', [PageController::class, 'privacy']);
Route::get('supprimer-mon-compte', [PageController::class, 'deleteAccount']);
