<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RecipeController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::put('/user', [UserController::class, 'update'])->middleware('auth:sanctum');
Route::get('/users', [UserController::class, 'index'])->middleware('auth:sanctum');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('/recipes', RecipeController::class);
    Route::get('/recipes/{recipe}/display-image', [RecipeController::class, 'displayImage']);
    Route::apiResource('/histories', HistoryController::class);
    Route::apiResource('/documents', DocumentController::class);
    Route::get('/documents/{document}/file', [DocumentController::class, 'file']);
});