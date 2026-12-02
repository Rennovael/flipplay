<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Public catalog endpoints.
Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show']);

// JWT-protected endpoints.
Route::middleware('auth:api')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::post('media', [MediaController::class, 'store']);
    Route::match(['put', 'patch'], 'media/{media}', [MediaController::class, 'update']);
    Route::post('media/{media}/cover', [MediaController::class, 'uploadCover']);
    Route::delete('media/{media}', [MediaController::class, 'destroy']);

    Route::middleware('collection.owner')->group(function () {
        Route::get('users/{user}/collection', [UserCollectionController::class, 'index']);
        Route::post('users/{user}/collection/{media}', [UserCollectionController::class, 'store']);
        Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'destroy']);
    });
});
