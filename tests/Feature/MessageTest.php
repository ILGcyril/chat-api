<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_get_room_messages()
    {
        $member = User::factory()->create();
        $room = Room::factory()->create();
        $room->users()->attach($member->id, ['role' => 'member']);
        $message = Message::factory()->create([
            'room_id' => $room->id,
            'user_id' => $member->id
        ]);
        
        $response = $this->actingAs($member)
            ->getJson("/api/rooms/{$room->id}/messages");

        $response->assertOk()
        ->assertJsonFragment([
            'id' => $message->id,
            'room_id' => $room->id,
            'content' => $message->content
        ])
        ->assertJsonStructure([
            'data',
            'links',
            'meta'
        ]);
    }

    public function test_non_member_cannot_get_room_messages()
    {
        $member = User::factory()->create();
        $room = Room::factory()->create();
        
        $response = $this->actingAs($member)
            ->getJson("/api/rooms/{$room->id}/messages");

        $response->assertStatus(403);
    }

    public function test_guest_cannot_get_room_messages()
    {
        $room = Room::factory()->create();
        //этот метод существует, все впорядке! $this->actingAsGuest() ошибок не вызывает. просто у меня новая версия ларавел
        $response = $this->actingAsGuest()
            ->getJson("/api/rooms/{$room->id}/messages");

        $response->assertStatus(401);
    }

    public function test_room_messages_are_paginated()
    {
        $member = User::factory()->create();
        $room = Room::factory()->create();
        $room->users()->attach($member->id, ['role' => 'member']);
        $message = Message::factory()->count(25)->create([
            'room_id' => $room->id,
            'user_id' => $member->id
        ]);
        
        $response = $this->actingAs($member)
            ->getJson("/api/rooms/{$room->id}/messages");

        $response->assertOk()
            ->assertJsonCount(20, 'data');
    }

    public function test_member_can_send_message()
    {
        $member = User::factory()->create();

        $room = Room::factory()->create();
        $room->users()->attach($member->id, ['role' => 'member']);

        $response = $this->actingAs($member)
            ->postJson("/api/rooms/{$room->id}/messages", [
                'content' => 'test content'
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('messages', [
            'user_id' => $member->id,
            'room_id' => $room->id,
            'content' => 'test content',
        ]);
    }

    public function test_guest_cannot_send_messages()
    {
        $room = Room::factory()->create();

        $response = $this->actingAsGuest()
            ->postJson("/api/rooms/{$room->id}/messages", [
                'content' => 'test content'
            ]);

        $response->assertUnauthorized();

        $this->assertDatabaseMissing('messages', [
            'room_id' => $room->id,
            'content' => 'test content'
        ]);
    }

    public function test_user_cannot_send_message_if_not_member()
    {
        $member = User::factory()->create();

        $room = Room::factory()->create();

        $response = $this->actingAs($member)
            ->postJson("/api/rooms/{$room->id}/messages", [
                'content' => 'test content'
            ]);
       
        $response->assertStatus(403);

        $this->assertDatabaseMissing('messages', [
            'room_id' => $room->id,
            'user_id' => $member->id,
            'content' => 'test content'
        ]);
    }

    public function test_content_must_be_required()
    {
        $member = User::factory()->create();

        $room = Room::factory()->create();
        $room->users()->attach($member->id, ['role' => 'member']);

        $response = $this->actingAs($member)
            ->postJson("/api/rooms/{$room->id}/messages", [
                'content' => ''
            ]);        

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['content']);;

        $this->assertDatabaseMissing('messages', [
            'room_id' => $room->id,
            'user_id' => $member->id,
            'content' => ''
        ]);
    }

    public function test_member_can_delete_own_message()
    {
        $member = User::factory()->create();

        $room = Room::factory()->create();
        $room->users()->attach($member->id, ['role' => 'member']);

        $message = Message::factory()->create([
            'room_id' => $room->id,
            'user_id' => $member->id
        ]);
        
        $response = $this->actingAs($member)
            ->deleteJson("/api/messages/{$message->id}");

        $response->assertOk();

        $this->assertSoftDeleted('messages', [
            'id' => $message->id,
            'room_id' => $room->id,
            'user_id' => $member->id,
            'content' => $message->content
        ]);
    }

    public function test_member_cannot_delete_other_user_message()
    {
        $firstMember = User::factory()->create();
        $secondMember = User::factory()->create();

        $room = Room::factory()->create();
        $room->users()->attach($firstMember->id, ['role' => 'member']);

        $message = Message::factory()->create([
            'room_id' => $room->id
        ]);
        
        $response = $this->actingAs($secondMember)
            ->deleteJson("/api/messages/{$message->id}");

        $response->assertStatus(403);

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'room_id' => $room->id,
        ]);
    }

    public function test_admin_can_delete_any_message()
    {
        $member = User::factory()->create();

        $room = Room::factory()->create();
        $room->users()->attach($member->id, ['role' => 'admin']);

        $message = Message::factory()->create([
            'room_id' => $room->id
        ]);
        
        $response = $this->actingAs($member)
            ->deleteJson("/api/messages/{$message->id}");

        $response->assertOk();

        $this->assertSoftDeleted('messages', [
            'id' => $message->id
        ]);
    }

    public function test_user_not_in_room_cannot_delete_message()
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();

        $message = Message::factory()->create([
            'room_id' => $room->id
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/messages/{$message->id}");

        $response->assertForbidden();
    }
}