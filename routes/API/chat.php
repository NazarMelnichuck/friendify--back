<?php

use App\Http\Controllers\API\ChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/chats', [ChatController::class, 'createChat']);
    Route::get('/chats/{userId}', [ChatController::class, 'getChats']);
    Route::get('/chats/{chatId}/messages', [ChatController::class, 'getMessages']);
    Route::post('/chats/{chatId}/messages', [ChatController::class, 'createMessage']);
});
