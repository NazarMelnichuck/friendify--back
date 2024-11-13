<?php

namespace App\Http\Controllers\API;

use App\Events\SentMessageEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\ChatResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use App\Models\Chat\Chat;
use App\Models\Chat\Message;
use App\Models\User;
use Illuminate\Http\Request;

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

//        $chats = Chat::with(['user1', 'user2', 'lastMessage'])
//            ->where('user_1_id', $userId)
//            ->orWhere('user_2_id', $userId)
//            ->get();

        $chats = Chat::query()->where('user_1_id', $userId)
            ->orWhere('user_2_id', $userId)
            ->get();

        $response = ChatResource::collection($chats);

        return response()->json([
            'data' => $response,
        ]);
    }

    // Get all messages for a specific chat
    public function getMessages($chatId)
    {
        $messages = Message::query()
            ->where('chat_id', $chatId)
            ->orderBy('created_at', 'asc')
            ->get();

        $response = MessageResource::collection($messages);

        $chat = Chat::query()->findOrFail($chatId);

        $friend_id = $chat->user_1_id == auth()->id() ? $chat->user_2_id : $chat->user_1_id;
        $friend = User::query()->findOrFail($friend_id);

        return response()->json([
            'data' => $response,
            'friend' => new UserResource($friend),
        ]);
    }

    // Create a new message
    public function createMessage(Request $request, $chatId)
    {
        $validated = $request->validate([
            'content' => 'required|string',
        ]);

        $message = Message::query()->create([
            'chat_id' => $chatId,
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        $chat = Chat::query()->find($chatId);
        $chat->last_message_id = $message->id;
        $chat->save();

        event(new SentMessageEvent($chatId, new MessageResource($message)));

        return response()->json($message, 201);
    }
}
