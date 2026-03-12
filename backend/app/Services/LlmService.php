<?php

namespace App\Services;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Bonus: LLM integration for AI-powered auto-responses in chat
 */
class LlmService
{
    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = config('services.openai.key', '');
        $this->model  = config('services.openai.model', 'gpt-3.5-turbo');
    }

    /**
     * Generate an AI response in the conversation
     */
    public function generateResponse(Conversation $conversation, Message $triggerMessage): void
    {
        if (!$this->apiKey) {
            return; // LLM not configured
        }

        // Get last 10 messages for context
        $history = $conversation->messages()
            ->with('user:id,name')
            ->latest()
            ->limit(10)
            ->get()
            ->reverse()
            ->map(fn($m) => [
                'role'    => 'user',
                'content' => "[{$m->user->name}]: {$m->content}",
            ])
            ->values()
            ->all();

        $response = Http::withToken($this->apiKey)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model'    => $this->model,
                'messages' => array_merge(
                    [['role' => 'system', 'content' => 'You are a helpful assistant in a team chat application. Respond briefly and helpfully.']],
                    $history,
                ),
                'max_tokens' => 200,
            ]);

        if ($response->ok()) {
            $content = $response->json('choices.0.message.content');

            // Find or create the AI bot user
            $botUser = User::firstOrCreate(
                ['email' => 'ai-bot@labzz.internal'],
                ['name' => 'Labzz AI', 'password' => bcrypt('bot')]
            );

            $message = $conversation->messages()->create([
                'user_id' => $botUser->id,
                'content' => $content,
                'type'    => 'text',
                'metadata'=> ['is_ai' => true],
            ]);

            $message->load('user:id,name,avatar');
            broadcast(new MessageSent($message));
        }
    }
}
