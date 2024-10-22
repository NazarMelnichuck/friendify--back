<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\FriendRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FriendController extends Controller
{
    /**
     * Display a listing of the friend requests.
     *
     * @param Request $request
     * @return JsonResource
     */
    public function getFriendRequests(Request $request)
    {
        $user = $request->user();

        $friendRequests = $user->getFriendRequests($user->id);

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
        $friend = User::findOrFail($friend_id);

        FriendRequest::create([
            'sender_id' => $user->id,
            'receiver_id' => $friend->id,
        ]);

        return response()->json(['message' => 'Friend request sent']);
    }
}
