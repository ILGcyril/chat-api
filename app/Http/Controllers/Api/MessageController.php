<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Requests\UpdateMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Models\Room;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class MessageController extends Controller
{
    use AuthorizesRequests;

    public function index(Room $room)
    {
        $this->authorize('view', $room);

        $messages = $room->messages()->with('user')->latest()->cursorPaginate(20);

        return MessageResource::collection($messages);
    }

    public function store(StoreMessageRequest $request, Room $room)
    {
        $this->authorize('sendMessage', $room);

        $data = $request->validated();

        $message = Message::create([
            'room_id' => $room->id,
            'user_id' => $request->user()->id,
            'content' => $data['content'],
        ]);

        broadcast(new MessageSent($message));

        return new MessageResource($message->load('user'));
    }

    public function update(UpdateMessageRequest $request, Message $message)
    {
        $this->authorize('update', $message);

        $message->update($request->validated());

        broadcast(new MessageUpdated($message))->toOthers();

        return new MessageResource($message->load('user'));
    }

    public function destroy(Message $message)
    {
        $this->authorize('delete', $message);
        
        $message->delete();

        broadcast(new MessageDeleted($message))->toOthers();

        return response()->json(['message' => 'message was deleted successfully']);
    }

    public function markAsRead(Room $room)
    {
        $lastMessageId = $room->messages()->latest()->value('id');

        $room->users()->updateExistingPivot(auth()->id(), [
            'last_read_message_id' => $lastMessageId
        ]);

        return response()->noContent();
    }

    public function unreadMessagesCount(Room $Room)
    {
        return Room::unreadMessagesCount(auth()->id());
    }
}
