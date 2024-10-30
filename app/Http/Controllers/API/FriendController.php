<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Friends;
use App\Models\User;
use Illuminate\Http\Request;

class FriendController extends Controller
{
    public function getFriends(Request $request)
    {
        $user = $request->user();

        $friends = $user->friends()->paginate(15);

        return UserResource::collection($friends);
    }

    public function getFriendInvites(Request $request)
    {
        $user = $request->user();

        $friendRequests = $user->receiver()
            ->where('status', 'pending')
            ->paginate(15);

        return UserResource::collection($friendRequests);
    }

    public function getFriendRequests(Request $request)
    {
        $user = $request->user();

        $friendRequests = $user->senders()
            ->where('status', 'pending')
            ->paginate(15);

        return UserResource::collection($friendRequests);
    }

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

    public function acceptRequest(Request $request, Int $id)
    {
        $friendRequest = Friends::query()->where('id', $id)->firstOrFail();

        if ($friendRequest->status !== 'accepted') {
            $friendRequest->update([
                'status' => 'accepted',
            ]);
        }

        return response()->json([
            'message' => 'Friend request accepted successfully',
            'friend_request' => $friendRequest,
        ], 200);
    }

    public function dismissRequest(Request $request, Int $id)
    {
        $friendRequest = Friends::query()->where('id', $id)->firstOrFail();

        $friendRequest->delete();

        return response()->json([
            'message' => 'Friend request dismissed successfully',
            'friend_request' => $friendRequest,
        ], 200);
    }

    public function deleteFriend(Request $request, Int $id)
    {
        $friendRequest = Friends::query()->where('id', $id)->firstOrFail();

        $friendRequest->delete();

        return response()->json([
            'message' => 'Friend request deleted successfully',
            'friend_request' => $friendRequest,
        ], 200);
    }
}
