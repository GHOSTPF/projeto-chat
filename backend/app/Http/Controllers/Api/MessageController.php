<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Events\TypingIndicator;
use App\Http\Controllers\Controller;
use App\Http\Resources\Message\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ElasticsearchService;
use App\Services\LlmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * @OA\Tag(name="Messages", description="Message operations")
 */
class MessageController extends Controller
{
    public function __construct(
        private readonly ElasticsearchService $search,
        private readonly LlmService $llm
    ) {}

    /**
     * List messages in a conversation (paginated)
     *
     * @OA\Get(
     *   path="/api/conversations/{id}/messages",
     *   tags={"Messages"},
     *   summary="Get paginated messages",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Messages list")
     * )
     */
    public function index(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $cacheKey = "conv_{$conversation->id}_messages_page_{$request->get('page', 1)}";

        $messages = Cache::remember($cacheKey, 60, function () use ($conversation) {
            return $conversation->messages()
                ->with(['user:id,name,avatar', 'parent.user:id,name'])
                ->latest()
                ->paginate(50);
        });

        // Mark conversation as read
        $conversation->participants()
            ->updateExistingPivot($request->user()->id, ['last_read_at' => now()]);

        return response()->json(MessageResource::collection($messages)->response()->getData(true));
    }

    /**
     * Send a new message
     *
     * @OA\Post(
     *   path="/api/conversations/{id}/messages",
     *   tags={"Messages"},
     *   summary="Send a message",
     *   security={{"sanctum":{}}},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"content"},
     *       @OA\Property(property="content", type="string"),
     *       @OA\Property(property="type", type="string", enum={"text","image","file"}),
     *       @OA\Property(property="parent_id", type="integer", nullable=true)
     *     )
     *   ),
     *   @OA\Response(response=201, description="Message sent")
     * )
     */
    public function store(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('participate', $conversation);

        $validated = $request->validate([
            'content'   => 'required|string|max:5000',
            'type'      => 'sometimes|in:text,image,file',
            'parent_id' => 'sometimes|nullable|exists:messages,id',
            'metadata'  => 'sometimes|array',
        ]);

        $message = $conversation->messages()->create([
            'user_id'  => $request->user()->id,
            'content'  => $validated['content'],
            'type'     => $validated['type'] ?? 'text',
            'parent_id'=> $validated['parent_id'] ?? null,
            'metadata' => $validated['metadata'] ?? null,
        ]);

        $message->load(['user:id,name,avatar', 'parent.user:id,name']);

        // Invalidate cache for this conversation's messages
        Cache::tags(["conv_{$conversation->id}"])->flush();

        // Broadcast to conversation participants via WebSocket
        broadcast(new MessageSent($message))->toOthers();

        // Index message in Elasticsearch for search
        $this->search->indexMessage($message);

        // Bonus: trigger LLM auto-response if enabled
        if ($request->boolean('request_ai_response')) {
            dispatch(fn() => $this->llm->generateResponse($conversation, $message));
        }

        return response()->json(new MessageResource($message), 201);
    }

    /**
     * Edit a message
     */
    public function update(Request $request, Conversation $conversation, Message $message): JsonResponse
    {
        $this->authorize('update', $message);

        $validated = $request->validate([
            'content' => 'required|string|max:5000',
        ]);

        $message->update([
            'content'   => $validated['content'],
            'is_edited' => true,
        ]);

        broadcast(new MessageSent($message->fresh(['user:id,name,avatar'])))->toOthers();
        Cache::tags(["conv_{$conversation->id}"])->flush();

        return response()->json(new MessageResource($message));
    }

    /**
     * Delete a message (soft delete)
     */
    public function destroy(Request $request, Conversation $conversation, Message $message): JsonResponse
    {
        $this->authorize('delete', $message);

        $message->delete();
        Cache::tags(["conv_{$conversation->id}"])->flush();

        return response()->json(['message' => 'Message deleted'], 200);
    }

    /**
     * Typing indicator — broadcast "user is typing"
     *
     * @OA\Post(
     *   path="/api/conversations/{id}/typing",
     *   tags={"Messages"},
     *   summary="Broadcast typing indicator",
     *   security={{"sanctum":{}}}
     * )
     */
    public function typing(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('participate', $conversation);

        broadcast(new TypingIndicator($request->user(), $conversation))->toOthers();

        return response()->json(['status' => 'ok']);
    }

    /**
     * Search messages in a conversation via Elasticsearch
     *
     * @OA\Get(
     *   path="/api/conversations/{id}/messages/search",
     *   tags={"Messages"},
     *   summary="Search messages",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="q", in="query", required=true, @OA\Schema(type="string"))
     * )
     */
    public function search(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $results = $this->search->searchMessages($conversation->id, $request->get('q'));

        return response()->json(['data' => $results]);
    }
}
