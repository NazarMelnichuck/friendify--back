<?php

namespace App\Http\Controllers\API;

use App\Enums\MessageReadStatus;
use App\Events\SentMessageEvent;
use App\Events\UpdateMessageStatusEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\ChatResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use App\Models\Chat\Chat;
use App\Models\Chat\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    // Create a new chat
    public function createChat(Request $request)
    {
        $validated = $request->validate([
            'sender_id' => 'required|exists:users,id',
            'recipient_id' => 'required|exists:users,id',
        ]);

        $chat = Chat::query()->create([
            'user_1_id' => $validated['sender_id'],
            'user_2_id' => $validated['recipient_id'],
        ]);

        return response()->json($chat, 201);
    }

    // Get all chats for a specific user
    public function getChats(Request $request)
    {
        $userId = $request->user()->id;

        $chats = Chat::query()->where('user_1_id', $userId)
            ->orWhere('user_2_id', $userId)
            ->get();

        $response = ChatResource::collection($chats);

        return response()->json([
            'data' => $response,
        ]);
    }

    // Get all messages for a specific chat
    public function getReadMessages(Request $request, $username)
    {
        $current_user = $request->user();
        $user_id = $current_user->id;

        $friend = User::query()->where('username', $username)->first();

        $chat_id = Chat::query()
            ->where(function ($query) use ($friend, $current_user) {
                $query->where('user_1_id', $current_user->id)
                    ->where('user_2_id', $friend->id);
            })
            ->orWhere(function ($query) use ($friend, $current_user) {
                $query->where('user_1_id', $friend->id)
                    ->where('user_2_id', $current_user->id);
            })
            ->value('id');

        $messages = Message::query()
            ->where('chat_id', $chat_id)
            ->where(function ($query) use ($user_id) {
                $query->where('read_status', 'read')
                    ->orWhere(function ($q) use ($user_id) {
                        $q->where('read_status', 'unread')
                            ->where('user_id', $user_id);
                    });
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        $reversedMessages = $messages->getCollection()->reverse();
        $messages->setCollection($reversedMessages);

        return MessageResource::collection($messages)
            ->additional([
                'friend' => new UserResource($friend),
                'chat_id' => $chat_id,
            ]);
    }

    public function getUnreadMessages(Request $request, $username)
    {
        $current_user = User::query()->findOrFail(auth()->id());
        $friend = User::query()->where('username', $username)->first();

        $chat = Chat::query()
            ->where(function ($query) use ($friend, $current_user) {
                $query->where('user_1_id', $current_user->id)
                    ->where('user_2_id', $friend->id);
            })
            ->orWhere(function ($query) use ($friend, $current_user) {
                $query->where('user_1_id', $friend->id)
                    ->where('user_2_id', $current_user->id);
            })
            ->firstOrFail();

        $chat_id = $chat->id;

        $messages = Message::query()
            ->where('chat_id', $chat_id)
            ->where('user_id', '!=', $current_user->id)
            ->where('read_status', 'unread')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(20);

//        foreach ($messages as $message) {
//            if ($message->user_id === $current_user->id) {
//                $message->read_status = MessageReadStatus::READ;
//            }
//        }

        return MessageResource::collection($messages)
            ->additional([
                'friend' => new UserResource($friend),
                'chat_id' => $chat_id,
                'unread_messages_ids' => $chat->getUnreadMessagesIds(),
            ]);
    }

    // Create a new message
    public function createMessage(Request $request, $chat_id = null)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'friend_id' => 'required|exists:users,id',
        ]);

        // Якщо чат ще не створено, створюємо новий
        if ($chat_id === null) {
            $chat = Chat::query()->create([
                'user_1_id' => auth()->id(),
                'user_2_id' => $validated['friend_id'],
            ]);
            $chat_id = $chat->id;
        }

        // Створюємо повідомлення
        $message = Message::query()->create([
            'chat_id' => $chat_id,
            'user_id' => auth()->id(),
            'content' => $validated['content'],
            'is_read' => false,
            'read_status' => 'unread',
        ]);

        // Оновлюємо останнє повідомлення у чаті
        $chat = Chat::query()->find($chat_id);
        $chat->last_message_id = $message->id;
        $chat->save();

        // Отримуємо друга для сповіщення
        $friend = User::query()->find($validated['friend_id']);

        // Відправляємо сповіщення
        $friend->notify(new NewMessageNotification($message));

        // Відправляємо бродкаст подію
        event(new SentMessageEvent($chat_id, new MessageResource($message)));

        return response()->json($message, 201);
    }

    public function updateMessageStatus(Request $request)
    {
        $messageIds = $request->input('message_ids', []);

        if (empty($messageIds)) {
            return response()->json(['error' => 'No message IDs provided'], 400);
        }

        $messages = Message::query()->whereIn('id', $messageIds)->get();

        if ($messages->isEmpty()) {
            return response()->json(['error' => 'Messages not found'], 404);
        }

        $chatId = $messages->first()->chat_id;

        Message::query()
            ->whereIn('id', $messageIds)
            ->update([
                'is_read' => true,
                'read_status' => MessageReadStatus::READ,
            ]);

        $latestMessage = $messages->sortByDesc('id')->first();

        Message::query()
            ->where('chat_id', $chatId)
            ->where('id', '<', $latestMessage->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_status' => MessageReadStatus::READ,
            ]);

        event(new UpdateMessageStatusEvent($chatId, $messageIds));

        return response()->json([
            'message' => 'Message statuses updated',
            'updated_messages' => $messageIds,
        ]);
    }

    public function updateLastReadMessage(Request $request, $username)
    {
        $current_user = User::query()->findOrFail(auth()->id());
        $friend = User::query()->where('username', $username)->firstOrFail();

        $chat_id = Chat::query()
            ->where(function ($query) use ($friend, $current_user) {
                $query->where('user_1_id', $current_user->id)
                    ->where('user_2_id', $friend->id);
            })
            ->orWhere(function ($query) use ($friend, $current_user) {
                $query->where('user_1_id', $friend->id)
                    ->where('user_2_id', $current_user->id);
            })
            ->value('id');

        $isMessageRead = Message::query()
            ->where('chat_id', $chat_id)
//            ->where('user_id', '!=', $current_user->id)
            ->where('is_read', true);

        $isMessageRead->update(['read_status' => MessageReadStatus::READ]);

        return response()->json(['message' => 'Updated read_status for one message']);
    }

    public function scrollTOLastMessage(Request $request, $chatId)
    {
        $userId = $request->user()->id;

        $messages = Message::query()
            ->where('chat_id', $chatId)
            ->where('user_id', '!=', $userId)
            ->where('read_status', MessageReadStatus::UNREAD);

        $messagesIds = $messages->pluck('id');

        event(new UpdateMessageStatusEvent($chatId, $messagesIds));

        $messages->update([
            'read_status' => MessageReadStatus::READ,
            'is_read' => true
        ]);

        return response()->json(['message' => 'All messages are read']);
    }
}
