<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsersController extends Controller
{
    public function index(Request $request)
    {
        $current_user = $request->user();

        $users = User::query()
            ->where('id', '!=', $current_user->id)
            ->paginate(15);

        return UserResource::collection($users);
    }

    public function getMe()
    {
        return new UserResource(auth()->user());
    }
}
