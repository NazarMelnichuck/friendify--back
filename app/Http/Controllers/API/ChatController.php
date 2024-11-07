<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Chat\Chat;
use App\Models\Chat\Message;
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
    public function getChats($userId)
    {
        $chats = Chat::with(['user1', 'user2', 'lastMessage'])
            ->where('user_1_id', $userId)
            ->orWhere('user_2_id', $userId)
            ->get();

        return response()->json($chats);
    }

    // Get all messages for a specific chat
    public function getMessages($chatId)
    {
        $messages = Message::query()->where('chat_id', $chatId)
            ->with('user', 'recipient')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($messages);
    }

    // Create a new message
    public function createMessage(Request $request, $chatId)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'recipient_id' => 'required|exists:users,id',
        ]);

        $message = Message::query()->create([
            'chat_id' => $chatId,
            'user_id' => auth()->id(), // поточний користувач
            'recipient_id' => $validated['recipient_id'],
            'content' => $validated['content'],
        ]);

        $chat = Chat::query()->find($chatId);
        $chat->last_message_id = $message->id;
        $chat->save();

        return response()->json($message, 201);
    }
}
