<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\PageController;


Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});
Route::middleware('auth:api')->group(function () {
    Route::prefix('tasks')->group(
        function(){
            Route::get('/', [TaskController::class, 'index']);
            Route::post('/', [TaskController::class, 'store']);
            Route::put('/', [TaskController::class, 'update']);
            Route::delete('/', [TaskController::class, 'delete']);
        }
    );
    Route::prefix('pages')->group(
        function(){
            Route::get('/', [PageController::class, 'index']);
            Route::post('/', [PageController::class, 'store']);
            Route::put('/', [PageController::class, 'update']);
            Route::delete('/', [PageController::class, 'delete']);
        }
    );
});

require __DIR__ . '/auth.php';
