<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ── Public routes ─────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// ── Protected routes ──────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::get('/me',                  [AuthController::class, 'me']);
        Route::post('/logout',             [AuthController::class, 'logout']);
        Route::post('/2fa/enable',         [AuthController::class, 'enableTwoFactor']);
        Route::post('/2fa/confirm',        [AuthController::class, 'confirmTwoFactor']);
        Route::post('/2fa/disable',        [AuthController::class, 'disableTwoFactor']);
        Route::post('/2fa/verify',         [AuthController::class, 'verifyTwoFactor']);
    });

    // Users
    Route::prefix('users')->group(function () {
        Route::get('/',           [UserController::class, 'index']);
        Route::get('/search',     [UserController::class, 'search']);
        Route::get('/me',         [UserController::class, 'show']); // own profile
        Route::put('/me',         [UserController::class, 'update']);
        Route::post('/me/avatar', [UserController::class, 'avatar']);
        Route::put('/me/password',[UserController::class, 'changePassword']);
        Route::delete('/me',      [UserController::class, 'destroy']);
        Route::get('/{user}',     [UserController::class, 'show']);
    });

    // Conversations
    Route::prefix('conversations')->group(function () {
        Route::get('/',       [ConversationController::class, 'index']);
        Route::post('/',      [ConversationController::class, 'store']);
        Route::get('/{conversation}',    [ConversationController::class, 'show']);
        Route::put('/{conversation}',    [ConversationController::class, 'update']);
        Route::delete('/{conversation}/leave', [ConversationController::class, 'leave']);

        // Messages within a conversation
        Route::get('/{conversation}/messages',        [MessageController::class, 'index']);
        Route::post('/{conversation}/messages',       [MessageController::class, 'store']);
        Route::put('/{conversation}/messages/{message}',    [MessageController::class, 'update']);
        Route::delete('/{conversation}/messages/{message}', [MessageController::class, 'destroy']);
        Route::post('/{conversation}/typing',         [MessageController::class, 'typing']);
        Route::get('/{conversation}/messages/search', [MessageController::class, 'search']);
    });
});
