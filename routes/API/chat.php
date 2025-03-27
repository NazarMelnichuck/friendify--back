<?php

use App\Http\Controllers\API\ChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/chats', [ChatController::class, 'createChat']);
    Route::get('/chats', [ChatController::class, 'getChats']);
    Route::get('/chats/{chatId}/messages/read', [ChatController::class, 'getReadMessages']);
    Route::get('/chats/{chatId}/messages/unread', [ChatController::class, 'getUnreadMessages']);
    Route::post('/chats/{chatId}/messages', [ChatController::class, 'createMessage']);
    Route::put('/chats/{username}/messages/status', [ChatController::class, 'updateMessageStatus']);
    Route::put('/chats/{username}/messages/last-read', [ChatController::class, 'updateLastReadMessage']);
    Route::post('/chats/{chatId}/messages/scroll-bottom', [ChatController::class, 'scrollTOLastMessage']);
});
