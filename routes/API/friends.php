<?php

use App\Http\Controllers\API\FriendController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::controller(FriendController::class)->group(function () {
        Route::get('friends', 'getFriends');
        Route::get('friends/requests', 'getFriendRequests');
        Route::post('friends', 'sentRequest');
        Route::post('friends/accept/{id}', 'acceptRequest');
        Route::delete('friends/{id}', 'deleteFriend');
    });
});
