<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileUserResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function index(Request $request)
    {
        $current_user = $request->user();
        $searchTerm = $request->query('q');

        $query = User::query()
            ->where('id', '!=', $current_user->id);

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('username', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        $users = $query->paginate(15);

        return UserResource::collection($users);
    }

    public function getMe()
    {
        return new UserResource(auth()->user());
    }

    public function getUser(Request $request, int $id)
    {
        $user = User::query()->findOrFail($id);
        return new ProfileUserResource($user);
    }

    public function getProfile()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        return new ProfileUserResource(auth()->user());
    }
}
