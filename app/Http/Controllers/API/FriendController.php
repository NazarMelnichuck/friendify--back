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
        $current_user = $request->user();
        $friend = User::query()->findOrFail($friend_id);

        // Перевірка на існуючий запит
        $existingRequest = FriendRequests::query()
            ->where(function ($query) use ($current_user, $friend_id) {
                $query->where('sender_id', $current_user->id)
                    ->where('receiver_id', $friend_id);
            })
            ->orWhere(function ($query) use ($current_user, $friend_id) {
                $query->where('sender_id', $friend_id)
                    ->where('receiver_id', $current_user->id);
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
            'sender_id' => $current_user->id,
            'receiver_id' => $friend->id,
        ]);

        // Надсилаємо сповіщення
        $friend->notify(
            new FriendNotification(
                $current_user,
                FriendNotificationType::NEW_REQUEST
            )
        );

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

            $current_user = $request->user();

            $friend_id = $current_user->id === $friendRequest->sender_id
                ? $friendRequest->receiver_id
                : $friendRequest->sender_id;

            $friend_user = User::query()->findOrFail($friend_id);

            $friend = null;

            DB::transaction(function () use ($friendRequest, &$friend, $request, $current_user, $friend_user) {
                $friend = Friends::query()->create([
                    'user_id' => $friendRequest->sender_id,
                    'friend_id' => $friendRequest->receiver_id,
                ]);

                $friendRequest->delete();
            });

            $friend_user->notify(
                new FriendNotification(
                    $current_user,
                    FriendNotificationType::FRIEND_REQUEST_ACCEPTED
                )
            );

            $current_user->notify(
                new FriendNotification(
                    $friend_user,
                    FriendNotificationType::FRIEND_REQUEST_ACCEPTED,
                    false
                )
            );

            $chatService = new ChatService();
            $chatService->createChatIfNotExists($senderId, $receiverId);

            return response()->json([
                'message' => 'Friend request accepted successfully',
                'friend_status' => new FriendStatusResource($friend_user),
            ]);
        } else {
            $senderId = $request->user_id;
            $senderUser = User::query()->findOrFail($senderId);
            $request->user()->notify(
                new FriendNotification(
                    $senderUser,
                    FriendNotificationType::SENDER_CANCEL_REQUEST
                )
            );

            return response()->json([
                'message' => 'Friend request not found',
                'friend_status' => new FriendStatusResource($senderUser),
            ]);
        }
    }

    public function dismissRequest(Request $request, Int $id)
    {
        $friendRequest = FriendRequests::query()->find($id);
        $dismissed_user_id = $request->user_id;
        $current_user = $request->user();
        $friend_user = User::query()->findOrFail($dismissed_user_id);


        if ($friendRequest) {

            $friend_user->notify(
                new FriendNotification(
                    $current_user,
                    FriendNotificationType::RECEIVER_CANCEL_REQUEST
                )
            );

            $friendRequest->delete();

            return response()->json([
                'message' => 'Friend request dismissed successfully',
                'friend_status' => new FriendStatusResource($friend_user),
            ]);
        } else {
            $friend = (new Friends())->getFriendByUserId($dismissed_user_id);

            $friend_user->notify(
                new FriendNotification(
                    $current_user,
                    FriendNotificationType::RECEIVER_CANCEL_REQUEST
                )
            );

            if ($friend) {
                $friend->delete();

                return response()->json([
                    'message' => 'Friend request dismissed successfully',
                    'friend_status' => new FriendStatusResource($friend_user),
                ]);
            } else {
                return response()->json([
                    'message' => 'Friend request not found',
                    'friend_status' => new FriendStatusResource($friend_user),
                ]);
            }
        }
    }

    public function deleteFriend(Request $request, Int $id)
    {
        $current_user = $request->user();
        $friendRelation = Friends::query()->where('id', $id)->firstOrFail();

        $friend_id = $request->user()->id === $friendRelation->user_id
            ? $friendRelation->friend_id
            : $friendRelation->user_id;

        $friend_user = User::query()->findOrFail($friend_id);

        $friend_user->notify(
            new FriendNotification(
                $current_user,
                FriendNotificationType::FRIEND_DELETED
            )
        );

        $friendRelation->delete();

        return response()->json([
            'message' => 'Friend request deleted successfully',
            'friend_status' => $friendRelation,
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
