<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\FriendStatusResource;
use App\Http\Resources\ProfileUserResource;
use App\Http\Resources\UserResource;
use App\Models\Chat\Chat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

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

    public function getMe(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $senders = FriendStatusResource::collection($user->senders()->get());
        $receivers = FriendStatusResource::collection($user->receiver()->get());

        $friendRelations = $senders->merge($receivers);
        return [
            'data' => new ProfileUserResource(auth()->user()),
            'notifications' => [
                'chats' => [
                    'chat_ids' => $user->getUnreadChats()->pluck('id')->toArray(),
                    'count' => $user->getUnreadChats()->count(),
                ],
                'friend_request_relations' => [
                    'data' => $friendRelations,
                    'friend_requests' => $user->receiver()->count(),
                ],
            ],
            'token' => $request->bearerToken()
        ];
    }

    public function getUser(Request $request, int $id)
    {
        $user = User::query()->findOrFail($id);
        return new ProfileUserResource($user);
    }

    public function getProfile(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        return new ProfileUserResource(auth()->user());
    }

    public function updateProfile()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (request()->boolean("is_avatar_change")) {
            if (request()->hasFile('image')) {
                $image = request()->file('image');

                request()->validate([
                    'image' => 'image|max:5000',
                ], [
                    'image.max' => 'EditProfile.Messages.imageSizeError'
                ]);

                $filePath = $image->store('uploads', 'public');

                $user->update([
                    'image' => $filePath,
                ]);
            } else {
                if ($user->image) {
                    Storage::disk('public')->delete($user->image);
                }

                $user->update([
                    'image' => null,
                ]);
            }
        }

        if (request()->has('birthday')) {
            $date = \Carbon\Carbon::parse(request("birthday"))->toIso8601String();

            $user->update([
                'birthday' => $date,
            ]);
        }

        $user->update(request()->except('image', 'birthday'));

        return new ProfileUserResource($user);
    }

    public function updatePassword()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        request()->validate([
            'old_password' => 'required',
            'new_password' => 'required|min:1|confirmed',
        ]);

        if (!\Hash::check(request('old_password'), $user->password)) {
            return response()->json(['message' => 'UpdatePassword.Messages.passwordIncorrect'], 422);
        }

        $user->update([
            'password' => \Hash::make(request('new_password')),
        ]);

        return response()->json(['message' => 'Password updated successfully']);
    }
}
