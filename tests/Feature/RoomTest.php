<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class RoomTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_user_can_join_in_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'public']);

        $response = $this->actingAs($user)
            ->postJson("/api/rooms/{$room->id}/join");

        $response->assertStatus(201);

        $this->assertDatabaseHas('room_user', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'role' => 'member'
        ]);
    }

    public function test_user_cannot_join_twice()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'public']);
        $room->users()->attach($user->id, ['role' => 'member']);

        $response = $this->actingAs($user)
            ->postJson("/api/rooms/{$room->id}/join");

        $response->assertStatus(409);

        $this->assertEquals(1, DB::table('room_user')
            ->where('user_id', $user->id)
            ->where('room_id', $room->id)
            ->count()
        );
    }

    public function test_user_cannot_join_private_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'private']);

        $response = $this->actingAs($user)
            ->postJson("/api/rooms/{$room->id}/join");

        $response->assertStatus(403);

        $this->assertDatabaseMissing('room_user', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'role' => 'member'
        ]);
    }

    public function test_guest_cannot_join_room()
    {
        $room = Room::factory()->create(['type' => 'public']);

        $response = $this->actingAsGuest()
            ->postJson("/api/rooms/{$room->id}/join");
        
        $response->assertStatus(401);
    }

    public function test_user_can_leave_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'public']);
        $room->users()->attach($user->id, ['role' => 'member']);

        $response = $this->actingAs($user)
            ->postJson("/api/rooms/{$room->id}/leave");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('room_user', [
            'room_id' => $room->id,
            'user_id' => $user->id
        ]);
    }

    public function test_user_cannot_leave_if_not_member()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'public']);

        $response = $this->actingAs($user)
        ->postJson("/api/rooms/{$room->id}/leave");
        
        $response->assertStatus(404);

        $response->assertJson([
            'message' => 'User is not in this room'
        ]);

        $this->assertDatabaseMissing('room_user', [
            'room_id' => $room->id,
            'user_id' => $user->id
        ]);
    }

    public function test_user_can_get_list_of_public_rooms()
    {
        $user = User::factory()->create();
        Room::factory()->count(3)->create(['type' => 'public']);
        Room::factory()->count(2)->create(['type' => 'private']);

        $response = $this->actingAs($user)
            ->getJson("/api/rooms");

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['type' => 'public'])
            ->assertJsonMissing(['type' => 'private'])
            ->assertJsonStructure([
                'data',
                'links',
                'meta'
            ]);
    }

    public function test_guest_can_get_list_of_public_rooms()
    {
        Room::factory()->count(3)->create(['type' => 'public']);
        Room::factory()->count(2)->create(['type' => 'private']);

        $response = $this->actingAsGuest()->getJson('/api/rooms');

        $response->assertStatus(401);
    }

    public function test_user_cannot_view_public_room_if_non_member()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'public']);

        $response = $this->actingAs($user)
            ->getJson("/api/rooms/{$room->id}");

        $response->assertStatus(403);
    }

    public function test_user_cannot_view_private_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'private']);

        $response = $this->actingAs($user)
            ->getJson("/api/rooms/{$room->id}");

        $response->assertStatus(403);
    }

    public function test_member_can_view_private_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['type' => 'private']);
        $room->users()->attach($user->id, ['role' => 'member']);

        $response = $this->actingAs($user)
            ->getJson("/api/rooms/{$room->id}");

        $response->assertStatus(200);

        $response->assertJsonFragment([
            'name' => $room->name,
            'type' => $room->type
        ]);
    }

    public function test_guest_cannot_view_private_room()
    {
        $room = Room::factory()->create(['type' => 'private']);

        $response = $this->actingAsGuest()->getJson("/api/rooms/{$room->id}");

        $response->assertStatus(401);
    }   

    public function test_user_can_get_his_rooms()
    {
        $user = User::factory()->create();
        $rooms = Room::factory()->count(3)->create();
        foreach ($rooms as $room) {
            $room->users()->attach($user->id, ['role' => 'member']);
        }

        $response = $this->actingAs($user)
            ->getjson("/api/rooms/getMyRooms");

        $response->assertOk()->assertJsonCount(3);
    }

    public function test_guest_cannot_get_his_rooms()
    {
        $response = $this->actingAsGuest()
            ->getJson("/api/rooms/getMyRooms");

        $response->assertStatus(401);
    }
    //тесты на метод store() в RoomController:
    public function test_user_can_create_room()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson("/api/rooms", [
                'name' => 'test_name',
                'type' => 'public',
            ]);
        
        $response->assertStatus(201);

        $this->assertDatabaseHas('rooms', [
            'name' => 'test_name',
            'type' => 'public',
        ]);

        $response->assertJsonFragment([
            'name' => 'test_name'
        ]);
    }

    public function test_guest_cannot_create_room()
    {
        $response = $this->actingAsGuest()
            ->postJson("/api/rooms", [
                'name' => 'test_name',
                'type' => 'public',
            ]);

        $response->assertStatus(401);
            
        $this->assertDatabaseMissing('rooms', [
            'name' => 'test_name',
            'type' => 'public',
        ]);
    }

    public function test_name_is_required()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson("/api/rooms", [
                'name' => '',
                'type' => 'public',
            ]);

        $response->assertStatus(422)->assertJsonValidationErrors('name');

        $this->assertDatabaseMissing('rooms', [
            'name' => '',
            'type' => 'public',
        ]);
    }
    
    public function test_type_must_be_valid()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson("/api/rooms", [
                'name' => 'test_name',
                'type' => '1111',
            ]);

        $response->assertStatus(422)->assertJsonValidationErrors('type');

        $this->assertDatabaseMissing('rooms', [
            'name' => 'test_name',
            'type' => '1111',
        ]);
    }
    // тесты на метод update() в RoomController:
    public function test_owner_can_update_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();
        $room->users()->attach($user->id, ['role' => 'owner']);

        $response = $this->actingAs($user)
            ->patchJson("/api/rooms/{$room->id}", [
                'name' => 'updated_room_name',
                'type' => 'public'
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'name' => 'updated_room_name',
            'type' => 'public'
        ]);

        $response->assertJsonFragment([
            'name' => 'updated_room_name'
        ]);
    }

    public function test_non_owner_cannot_update_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();

        $response = $this->actingAs($user)
            ->patchJson("/api/rooms/{$room->id}", [
                'name' => 'updated_room_name',
                'type' => 'public'
            ]);

        $response->assertStatus(403);

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'name' => $room->name,
            'type' => $room->type,
        ]);
    }

    public function test_guest_cannot_update_room()
    {
        $room = Room::factory()->create();

        $response = $this->actingAsGuest()
            ->patchJson("/api/rooms/{$room->id}", [
                'name' => 'updated_room_name',
                'type' => 'public'
            ]);

        $response->assertUnauthorized();
    }

    public function test_update_validation_works()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();
        $room->users()->attach($user->id, ['role' => 'owner']);

        $response = $this->actingAs($user)
            ->patchJson("/api/rooms/{$room->id}", [
                'name' => '',
                'type' => ''
            ]);
        
        $response->assertStatus(422)->assertJsonValidationErrors(['name', 'type']);

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'name' => $room->name,
            'type' => $room->type,
        ]);
    }
    // тесты на метод destroy() в RoomController:
    public function test_owner_can_delete_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();
        $room->users()->attach($user->id, ['role' => 'owner']);

        $response = $this->actingAs($user)
            ->deleteJson("/api/rooms/{$room->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('rooms', [
            'id'   => $room->id,
            'name' => $room->name,
            'type' => $room->type
        ]);
    }

    public function test_non_owner_cannot_delete_room()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();

        $response = $this->actingAs($user)
            ->deleteJson("/api/rooms/{$room->id}");

        $response->assertStatus(403);

        $this->assertDatabaseHas('rooms', [
            'id'   => $room->id,
            'name' => $room->name,
            'type' => $room->type
        ]);
    }

    public function test_guest_cannot_delete_room()
    {
        $room = Room::factory()->create();

        $response = $this->actingAsGuest()
            ->deleteJson("/api/rooms/{$room->id}");

        $response->assertStatus(401);

        $this->assertDatabaseHas('rooms', [
            'id'   => $room->id,
            'name' => $room->name,
            'type' => $room->type
        ]);
    }
}