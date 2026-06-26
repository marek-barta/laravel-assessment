<?php

use App\Http\Controllers\Api\TaskCommentsController;
use App\Http\Controllers\Api\TaskFilteredController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/tasks/filtered/{statusFilter}/{nameFilter?}', [TaskFilteredController::class, 'index']);
    Route::apiResource('tasks', TaskController::class);
    Route::apiResource('comments', TaskCommentsController::class)->only(['index', 'store']);
});
