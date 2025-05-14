<?php

namespace App\Http\Controllers\API;

use App\Enums\FriendNotificationType;
use App\Http\Controllers\Controller;
use App\Http\Resources\FriendStatusResource;
use App\Http\Resources\UserResource;
use App\Models\FriendRequests;
use App\Models\Friends;
use App\Models\User;
use App\Notifications\FriendNotification;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    public function getFriends(Request $request)
    {
        $user = $request->user();
        $searchTerm = $request->query('q');

        $friendsQuery = $user->friends();

        if ($searchTerm) {
            $friendsQuery->where(function ($q) use ($searchTerm) {
                $q->where('username', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        $friendsQuery->orderBy('friend_created_at', 'desc');

        $friends = $friendsQuery->paginate(15);

        return UserResource::collection($friends);
    }

    public function getFriendInvites(Request $request)
    {
        $user = $request->user();
        $searchTerm = $request->query('q');

        $invitesQuery = $user->receiver();

        if ($searchTerm) {
            $invitesQuery->where(function ($q) use ($searchTerm) {
                $q->where('username', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        $invitesQuery->orderBy('friend_requests.created_at', 'desc');

        $invites = $invitesQuery->paginate(15);

        return UserResource::collection($invites);
    }

    public function getFriendRequests(Request $request)
    {
        $user = $request->user();
        $searchTerm = $request->query('q');

        $requestQuery = $user->senders();

        if ($searchTerm) {
            $requestQuery->where(function ($q) use ($searchTerm) {
                $q->where('username', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        $requestQuery->orderBy('friend_requests.created_at', 'desc');

        $friendRequests = $requestQuery->paginate(15);

        return UserResource::collection($friendRequests);
    }

    public function sentRequest(Request $request)
    {
        $friend_id = $request->input('friend_id');
        $user = $request->user();
        $friend = User::query()->findOrFail($friend_id);

        // Перевірка на існуючий запит
        $existingRequest = FriendRequests::query()
            ->where(function ($query) use ($user, $friend_id) {
                $query->where('sender_id', $user->id)
                    ->where('receiver_id', $friend_id);
            })
            ->orWhere(function ($query) use ($user, $friend_id) {
                $query->where('sender_id', $friend_id)
                    ->where('receiver_id', $user->id);
            })
            ->first();

        // Якщо запит уже існує, повертаємо відповідь
        if ($existingRequest) {
            return response()->json([
                'message' => 'Friend request already exists',
                'friend_status' => new FriendStatusResource($friend),
            ], 200);
        }

        // Створюємо новий запит на дружбу
        FriendRequests::query()->create([
            'sender_id' => $user->id,
            'receiver_id' => $friend->id,
        ]);

        // Надсилаємо сповіщення
        $friend->notify(new FriendNotification($user, $friend, FriendNotificationType::NEW_REQUEST));

        // Повертаємо відповідь
        return response()->json([
            'message' => 'Friend request sent successfully',
            'friend_status' => new FriendStatusResource($friend),
        ], 200);
    }

    public function acceptRequest(Request $request, Int $id)
    {
        $friendRequest = FriendRequests::query()->find($id);

        if ($friendRequest) {
            $senderId = $friendRequest->sender_id;
            $receiverId = $friendRequest->receiver_id;

            $senderUser = User::query()->findOrFail($senderId);
            $receiverUser = User::query()->findOrFail($receiverId);

            $friend = null;

            DB::transaction(function () use ($friendRequest, &$friend) {
                $friend = Friends::query()->create([
                    'user_id' => $friendRequest->sender_id,
                    'friend_id' => $friendRequest->receiver_id,
                ]);

                $friendRequest->delete();
            });

            $chatService = new ChatService();
            $chatService->createChatIfNotExists($senderId, $receiverId);

            $senderUser->notify(new FriendNotification($receiverUser, $senderUser,FriendNotificationType::FRIEND_REQUEST_ACCEPTED));

            return response()->json([
                'message' => 'Friend request accepted successfully',
                'friend_status' => new FriendStatusResource($senderUser),
            ], 200);
        } else {
            $senderId = $request->user_id;
            $senderUser = User::query()->findOrFail($senderId);
            $request->user()->notify(new FriendNotification($senderUser, $senderUser, FriendNotificationType::SENDER_CANCEL_REQUEST));

            return response()->json([
                'message' => 'Friend request not found',
                'friend_status' => new FriendStatusResource($senderUser),
            ], 200);
        }
    }

    public function dismissRequest(Request $request, Int $id)
    {
        $friendRequest = FriendRequests::query()->find($id);
        $dismissed_user_id = $request->user_id;

        if ($friendRequest) {
            $friend = User::query()->find($dismissed_user_id);

            $friendRequest->delete();

            return response()->json([
                'message' => 'Friend request dismissed successfully',
                'friend_status' => new FriendStatusResource($friend),
            ], 200);
        } else {
            $friend = (new Friends())->getFriendByUserId($dismissed_user_id);
            $friendUser = User::query()->findOrFail($dismissed_user_id);

            if ($friend) {
                $friend->delete();

                return response()->json([
                    'message' => 'Friend request dismissed successfully',
                    'friend_status' => new FriendStatusResource($friendUser),
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Friend request not found',
                    'friend_status' => new FriendStatusResource($friendUser),
                ], 200);
            }
        }
    }

    public function deleteFriend(Request $request, Int $id)
    {
        $friendRequest = Friends::query()->where('id', $id)->firstOrFail();

        $friendRequest->delete();

        return response()->json([
            'message' => 'Friend request deleted successfully',
            'friend_status' => $friendRequest,
        ], 200);
    }

    public function getFriendStatus(Request $request, Int $id)
    {
        $user = User::query()->findOrFail($id);
        return response()->json([
            'friend_status' => (new FriendStatusResource($user))->resolve($request),
        ], 200);
    }
}
