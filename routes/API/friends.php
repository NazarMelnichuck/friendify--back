<?php

use App\Http\Controllers\API\FriendController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::controller(FriendController::class)->group(function () {
        Route::get('friends', 'getFriends');
        Route::get('friends/invites', 'getFriendInvites');
        Route::get('friends/requests', 'getFriendRequests');
        Route::post('friends', 'sentRequest');
        Route::put('friends/accept/{id}', 'acceptRequest');
        Route::delete('friends/dismiss/{id}', 'dismissRequest');
        Route::delete('friends/{id}', 'deleteFriend');
        Route::get('friends/status/{id}', 'getFriendStatus');
    });
});
