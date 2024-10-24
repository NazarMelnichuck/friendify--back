<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Friends;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FriendController extends Controller
{
    /**
     * Display a listing of the friend requests.
     *
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function getFriendRequests(Request $request)
    {
        $user = $request->user();

        $friendRequests = $user->receivedFriendRequests()
            ->with('sender')
            ->paginate(15);

        return UserResource::collection($friendRequests);
    }

    /**
     * Send a friend request.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sentRequest(Request $request)
    {
        $friend_id = $request->input('friend_id');
        $user = $request->user();
        $friend = User::query()->findOrFail($friend_id);

        Friends::query()->create([
            'sender_id' => $user->id,
            'receiver_id' => $friend->id,
        ]);

        return response()->json(['message' => 'Friend request sent']);
    }
}
