<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\QuestController;
use Illuminate\Support\Facades\Route;

// Auth routes (public)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (butuh token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);

    // CRUD Quests
    Route::get('/quests', [QuestController::class, 'index']);
    Route::post('/quests', [QuestController::class, 'store']);
    Route::get('/quests/{quest}', [QuestController::class, 'show']);
    Route::put('/quests/{quest}', [QuestController::class, 'update']);
    Route::delete('/quests/{quest}', [QuestController::class, 'destroy']);

    // Aksi khusus: tandai quest selesai (trigger EXP/Coin)
    Route::patch('/quests/{quest}/complete', [QuestController::class, 'complete']);
});