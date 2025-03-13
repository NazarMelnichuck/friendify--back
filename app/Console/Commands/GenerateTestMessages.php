<?php

namespace App\Console\Commands;

use App\Models\Chat\Message;
use App\Models\User;
use Illuminate\Console\Command;

class GenerateTestMessages extends Command
{
    protected $signature = 'messages:generate {chatId} {count=10}';
    protected $description = 'Генерує тестові повідомлення для вказаного чату';

    public function handle()
    {
        $chatId = $this->argument('chatId');
        $count = (int) $this->argument('count');

        $senderId = 2;
        $receiverId = User::query()->where('id', '!=', $senderId)->inRandomOrder()->first()?->id;

        if (!$receiverId) {
            $this->error('Не вказано id отримувача.');
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            Message::query()->create([
                'chat_id' => $chatId,
                'user_id' => $i % 2 === 0 ? $senderId : $receiverId,
                'content' => "Тестове повідомлення " . ($i + 1),
                'read_status' => 'unread',
                'is_read' => false,
                'created_at' => now()->subMinutes($count - $i),
                'updated_at' => now(),
            ]);
        }

        $this->info("Створено $count повідомлень для чату $chatId.");
    }
}
