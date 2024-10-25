<?php

use App\Http\Controllers\API\FriendController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::controller(FriendController::class)->group(function () {
        Route::get('friends', 'getFriendRequests');
        Route::post('friends', 'sentRequest');
        Route::post('friends/accept/{id}', 'acceptRequest');
    });
});
