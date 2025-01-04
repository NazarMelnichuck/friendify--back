<?php

use Illuminate\Support\Facades\Route;
use \App\Http\Controllers\API\UsersController;

Route::get('users', [UsersController::class, 'index'])->middleware('auth:sanctum');
Route::get('/me', [UsersController::class, 'getMe'])->middleware('auth:sanctum');
Route::get('/profile', [UsersController::class, 'getProfile'])->middleware('auth:sanctum');
Route::get('users/{id}', [UsersController::class, 'getUser'])->middleware('auth:sanctum');
