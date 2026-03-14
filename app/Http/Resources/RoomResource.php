<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'unread_messages' => $this->unreadMessagesCount(),
            'last_message' => $this->lastMessage,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'owner' => $this->owner->first() ? [
                'id' => $this->owner->first()->id,
                'name' => $this->owner->first()->name,
            ] : null,
        ];
    }
}
