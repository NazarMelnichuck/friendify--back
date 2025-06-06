<?php

namespace App\Console\Commands;

use App\Models\Chat\Chat;
use App\Models\Chat\Message;
use App\Models\User;
use Illuminate\Console\Command;

class GenerateTestMessages extends Command
{
    protected $signature = 'messages:generate {receiverId} {senderId} {count=10}';
    protected $description = 'Генерує тестові повідомлення між двома користувачами';

    public function handle()
    {
        $senderId = (int) $this->argument('senderId');
        $receiverId = (int) $this->argument('receiverId');
        $count = (int) $this->argument('count');

        // Шукаємо чат між вказаними користувачами
        $chat = Chat::query()
            ->where(function ($query) use ($senderId, $receiverId) {
                $query->where('user_1_id', $senderId)->where('user_2_id', $receiverId);
            })
            ->orWhere(function ($query) use ($senderId, $receiverId) {
                $query->where('user_1_id', $receiverId)->where('user_2_id', $senderId);
            })
            ->firstOrFail();

        // Отримуємо імена користувачів
        $senderName = User::query()->find($senderId)?->username ?? "Користувач ($senderId)";
        $receiverName = User::query()->find($receiverId)?->username ?? "Користувач ($receiverId)";

        $timestamp = now();

        for ($i = 0; $i < $count; $i++) {
            Message::query()->create([
                'chat_id' => $chat->id,
                'user_id' => $receiverId,
                'content' => "Тестове повідомлення " . ($i + 1),
                'read_status' => 'unread',
                'is_read' => false,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        $this->info("Створено $count повідомлень у чаті між $senderName та $receiverName (chat_id: {$chat->id}).");
    }
}
