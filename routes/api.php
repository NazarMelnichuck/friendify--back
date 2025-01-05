<?php

use App\Events\UserOnlineEvent;
use App\Http\Controllers\API\RegisterController;
use App\Http\Controllers\API\UsersController;
use App\Http\Controllers\API\FriendController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::controller(RegisterController::class)->group(function(){
    Route::post('register', 'register');
    Route::post('login', 'login');
    Route::post('logout', 'logout')->middleware('auth:sanctum');
});

require ('API/user.php');
require ('API/friends.php');
require ('API/chat.php');
require ('API/post.php');
