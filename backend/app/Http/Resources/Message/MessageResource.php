<?php

namespace App\Http\Resources\Message;

use App\Http\Resources\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'content'         => $this->content,
            'type'            => $this->type,
            'metadata'        => $this->metadata,
            'is_edited'       => $this->is_edited,
            'parent_id'       => $this->parent_id,
            'parent'          => new MessageResource($this->whenLoaded('parent')),
            'conversation_id' => $this->conversation_id,
            'user'            => new UserResource($this->whenLoaded('user')),
            'created_at'      => $this->created_at->toIso8601String(),
            'updated_at'      => $this->updated_at->toIso8601String(),
        ];
    }
}
