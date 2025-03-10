<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UpdateMessageStatusEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $chat_id;
    public array|int $messageId;

    /**
     * Create a new event instance.
     */
    public function __construct($chat_id, $messageId)
    {
        $this->chat_id = $chat_id;
        $this->messageId = is_array($messageId) ? $messageId : [$messageId];
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.' . $this->chat_id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'message_ids' => $this->messageId,
            'is_read' => true,
            'read_status' => 'read',
        ];
    }
}
