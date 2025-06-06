<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\PostController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('posts', [PostController::class, 'getPosts']);
    Route::post('post', [PostController::class, 'createPost']);
    Route::delete('posts/{post}', [PostController::class, 'deletePost']);
    Route::post('/posts/{id}/like', [PostController::class, 'likePost'])->middleware('auth');
    Route::delete('/posts/{id}/like', [PostController::class, 'unlikePost'])->middleware('auth');
});
