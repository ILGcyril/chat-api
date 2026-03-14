<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $rooms = Room::where('type', 'public')->with(['owner', 'users'])->latest()->paginate(10);
        
        return RoomResource::collection($rooms);
    }

    public function store(StoreRoomRequest $request)
    {
        return DB::transaction(function () use ($request) {
    
            $room = Room::create([
                'name' => $request->name,
                'type' => $request->type
            ]);
    
            $room->users()->attach($request->user()->id, ['role' => 'owner']);
    
            return new RoomResource($room);
        });
    }

    public function show(Room $room)
    {
        $this->authorize('view', $room);

        return new RoomResource($room->load('owner', 'users'));
    }

    public function update(UpdateRoomRequest $request, Room $room)
    {
        $this->authorize('update', $room);

        $room->update($request->validated());

        return new RoomResource($room->load('owner'));
    }

    public function destroy(Room $room)
    {
        $this->authorize('delete', $room);

        $room->delete();

        return response()->json(["message" => "the room has been deleted succesfully"]);
    }

    public function join(Request $request, Room $room)
    {
        $userId = $request->user()->id;

        if($room->users()->where('user_id', $userId)->exists()) {
            return response()->json(['message' => 'user is already in this room'], 409);
        }

        if ($room->type === 'private') {
            return response()->json(['message' => 'this room is private'], 403);
        }

        $room->users()->attach($userId, ['role' => 'member']);

        return response()->json(['message' => 'user was added to the room succesfully'], 201);
    }

    public function getMyRooms(Request $request)
    {
        $rooms = $request->user()->rooms;;
        return response()->json($rooms);
    }

    public function leave(Request $request, Room $room)
    {
        $userId = $request->user()->id;

        if (!$room->users()->where('user_id', $userId)->exists()) {
            return response()->json(['message' => 'User is not in this room'], 404);
        }

        $room->users()->detach($userId);

        return response()->json(['message' => 'User left the room successfully']);
    }
}
