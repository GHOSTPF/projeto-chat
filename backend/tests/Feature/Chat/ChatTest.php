<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;
    private User $bob;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alice = User::factory()->create(['name' => 'Alice']);
        $this->bob   = User::factory()->create(['name' => 'Bob']);
        $this->token = $this->alice->createToken('test')->plainTextToken;
    }

    public function test_user_can_create_direct_conversation(): void
    {
        $this->withHeader('Authorization', "Bearer {$this->token}")
             ->postJson('/api/conversations', [
                 'type'         => 'direct',
                 'participants' => [$this->bob->id],
             ])
             ->assertStatus(201)
             ->assertJsonStructure(['id', 'type', 'participants']);
    }

    public function test_user_can_send_message(): void
    {
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->alice->id]);
        $conv->participants()->attach([
            $this->alice->id => ['joined_at' => now(), 'last_read_at' => now()],
            $this->bob->id   => ['joined_at' => now(), 'last_read_at' => now()],
        ]);

        $this->withHeader('Authorization', "Bearer {$this->token}")
             ->postJson("/api/conversations/{$conv->id}/messages", [
                 'content' => 'Olá Bob!',
             ])
             ->assertStatus(201)
             ->assertJsonPath('content', 'Olá Bob!');
    }

    public function test_user_can_list_messages_paginated(): void
    {
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->alice->id]);
        $conv->participants()->attach([
            $this->alice->id => ['joined_at' => now(), 'last_read_at' => now()],
            $this->bob->id   => ['joined_at' => now(), 'last_read_at' => now()],
        ]);

        // Create 5 messages
        for ($i = 0; $i < 5; $i++) {
            $conv->messages()->create([
                'user_id' => $this->alice->id,
                'content' => "Mensagem {$i}",
            ]);
        }

        $this->withHeader('Authorization', "Bearer {$this->token}")
             ->getJson("/api/conversations/{$conv->id}/messages")
             ->assertOk()
             ->assertJsonStructure(['data', 'meta', 'links']);
    }

    public function test_non_participant_cannot_view_conversation(): void
    {
        $carol = User::factory()->create();
        $conv  = Conversation::create(['type' => 'direct', 'created_by' => $this->alice->id]);

        $carolToken = $carol->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$carolToken}")
             ->getJson("/api/conversations/{$conv->id}/messages")
             ->assertStatus(403);
    }

    public function test_user_can_edit_own_message(): void
    {
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->alice->id]);
        $conv->participants()->attach([
            $this->alice->id => ['joined_at' => now(), 'last_read_at' => now()],
        ]);

        $msg = $conv->messages()->create([
            'user_id' => $this->alice->id,
            'content' => 'Mensagem original',
        ]);

        $this->withHeader('Authorization', "Bearer {$this->token}")
             ->putJson("/api/conversations/{$conv->id}/messages/{$msg->id}", [
                 'content' => 'Mensagem editada',
             ])
             ->assertOk()
             ->assertJsonPath('is_edited', true);
    }

    public function test_user_cannot_edit_others_message(): void
    {
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->alice->id]);
        $conv->participants()->attach([
            $this->alice->id => ['joined_at' => now(), 'last_read_at' => now()],
            $this->bob->id   => ['joined_at' => now(), 'last_read_at' => now()],
        ]);

        $msg = $conv->messages()->create([
            'user_id' => $this->bob->id,
            'content' => 'Mensagem do Bob',
        ]);

        // Alice tries to edit Bob's message
        $this->withHeader('Authorization', "Bearer {$this->token}")
             ->putJson("/api/conversations/{$conv->id}/messages/{$msg->id}", [
                 'content' => 'Tentativa de edição',
             ])
             ->assertStatus(403);
    }
}
