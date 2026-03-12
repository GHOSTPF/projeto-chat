<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Message $message) {}

    /**
     * Broadcast on the presence channel for this conversation
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel("conversation.{$this->message->conversation_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'id'              => $this->message->id,
            'content'         => $this->message->content,
            'type'            => $this->message->type,
            'is_edited'       => $this->message->is_edited,
            'created_at'      => $this->message->created_at->toIso8601String(),
            'conversation_id' => $this->message->conversation_id,
            'parent_id'       => $this->message->parent_id,
            'user'            => [
                'id'     => $this->message->user->id,
                'name'   => $this->message->user->name,
                'avatar' => $this->message->user->avatar,
            ],
        ];
    }
}
