<?php

use App\Events\UserOnlineEvent;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\UsersController;
use App\Http\Controllers\API\FriendController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->group(function(){
    Route::post('register', 'register');
    Route::post('login', 'login');
    Route::get('auth/google/login', 'loginWithGoogle');
    Route::post('auth/google/callback', 'handleGoogleCallback');
    Route::post('logout', 'logout')->middleware('auth:sanctum');
    Route::post('password/forgot', 'sendResetLinkEmail');
    Route::post('password/reset','reset')->name('password.reset');
});

require ('API/user.php');
require ('API/friends.php');
require ('API/chat.php');
require ('API/post.php');
