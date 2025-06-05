<?php

use Illuminate\Support\Facades\Route;
use \App\Http\Controllers\API\UsersController;

//Route::get('sanctum/csrf-cookie', [\Laravel\Sanctum\Http\Controllers\CsrfCookieController::class, 'show']);

Route::get('/me', [UsersController::class, 'getMe'])->middleware('auth:sanctum');
Route::get('users', [UsersController::class, 'index'])->middleware('auth:sanctum');
Route::get('users/{id}', [UsersController::class, 'getUser'])->middleware('auth:sanctum');
Route::get('/profile', [UsersController::class, 'getProfile'])->middleware('auth:sanctum');
Route::post('/profile/edit', [UsersController::class, 'updateProfile'])->middleware('auth:sanctum');
Route::post('/profile/update-password', [UsersController::class, 'updatePassword'])->middleware('auth:sanctum');
