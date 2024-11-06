<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Friends;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    public function getFriends(Request $request)
    {
        $user = $request->user();
        $searchTerm = $request->query('q');

        // Перший підзапит для друзів, де користувач є відправником
        $friendsQuery1 = DB::table('users')
            ->join('friends', 'users.id', '=', 'friends.receiver_id')
            ->where('friends.sender_id', $user->id)
            ->where('friends.status', 'accepted')
            ->select('users.*', 'friends.updated_at as friend_updated_at');

        // Другий підзапит для друзів, де користувач є отримувачем
        $friendsQuery2 = DB::table('users')
            ->join('friends', 'users.id', '=', 'friends.sender_id')
            ->where('friends.receiver_id', $user->id)
            ->where('friends.status', 'accepted')
            ->select('users.*', 'friends.updated_at as friend_updated_at');

        // Об'єднуємо обидва підзапити
        $friends = DB::table(DB::raw("({$friendsQuery1->toSql()} UNION ALL {$friendsQuery2->toSql()}) as friends_union"))
            ->mergeBindings($friendsQuery1) // Потрібно для коректного злиття запитів
            ->mergeBindings($friendsQuery2)
            ->when($searchTerm, function ($query) use ($searchTerm) {
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('username', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('email', 'LIKE', "%{$searchTerm}%");
                });
            })
            ->orderBy('friend_updated_at', 'desc') // Сортуємо за `friend_updated_at`
            ->paginate(15);

        return UserResource::collection($friends);
    }

    public function getFriendInvites(Request $request)
    {
        $user = $request->user();
        $searchTerm = $request->query('q');

        $friendRequests = $user->receiver()
            ->where('status', 'pending');

        if ($friendRequests) {
            $friendRequests->where(function ($q) use ($searchTerm) {
                $q->where('username', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        $friendRequests = $friendRequests->paginate(15);

        return UserResource::collection($friendRequests);
    }

    public function getFriendRequests(Request $request)
    {
        $user = $request->user();
        $searchTerm = $request->query('q');

        $friendRequests = $user->senders()
            ->where('status', 'pending');

        if ($friendRequests) {
            $friendRequests->where(function ($q) use ($searchTerm) {
                $q->where('username', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        $friendRequests = $friendRequests->paginate(15);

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
