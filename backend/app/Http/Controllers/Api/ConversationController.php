<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\ConversationResource;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ElasticsearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * @OA\Tag(name="Conversations", description="Conversation management")
 */
class ConversationController extends Controller
{
    public function __construct(
        private readonly ElasticsearchService $search
    ) {}

    /**
     * List conversations for the authenticated user
     *
     * @OA\Get(
     *   path="/api/conversations",
     *   tags={"Conversations"},
     *   summary="List user conversations",
     *   security={{"sanctum":{}}}
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $cacheKey = "user_{$userId}_conversations";

        $conversations = Cache::remember($cacheKey, 30, function () use ($userId) {
            return Conversation::whereHas('participants', fn($q) => $q->where('user_id', $userId))
                ->with([
                    'participants:id,name,avatar,is_online',
                    'latestMessage.user:id,name',
                ])
                ->withCount(['messages as unread_count' => function ($q) use ($userId) {
                    $q->whereHas('conversation.participants', function ($pq) use ($userId) {
                        $pq->where('user_id', $userId)
                           ->whereColumn('messages.created_at', '>', 'conversation_participants.last_read_at');
                    });
                }])
                ->orderByDesc('updated_at')
                ->paginate(20);
        });

        return response()->json(ConversationResource::collection($conversations)->response()->getData(true));
    }

    /**
     * Create a new conversation (direct or group)
     *
     * @OA\Post(
     *   path="/api/conversations",
     *   tags={"Conversations"},
     *   summary="Create conversation",
     *   security={{"sanctum":{}}},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"participants"},
     *       @OA\Property(property="name", type="string"),
     *       @OA\Property(property="type", type="string", enum={"direct","group"}),
     *       @OA\Property(property="participants", type="array", @OA\Items(type="integer"))
     *     )
     *   )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'         => 'sometimes|string|max:100',
            'type'         => 'required|in:direct,group',
            'participants' => 'required|array|min:1',
            'participants.*' => 'exists:users,id',
            'description'  => 'sometimes|string|max:500',
        ]);

        // For direct chats, check if one already exists
        if ($validated['type'] === 'direct') {
            $otherId = $validated['participants'][0];
            $existing = $this->findDirectConversation($request->user()->id, $otherId);
            if ($existing) {
                return response()->json(new ConversationResource($existing->load('participants')));
            }
        }

        $conversation = Conversation::create([
            'name'        => $validated['name'] ?? null,
            'type'        => $validated['type'],
            'description' => $validated['description'] ?? null,
            'created_by'  => $request->user()->id,
        ]);

        // Attach current user + participants
        $participantIds = array_unique(array_merge([$request->user()->id], $validated['participants']));
        foreach ($participantIds as $pid) {
            $conversation->participants()->attach($pid, [
                'joined_at'    => now(),
                'last_read_at' => now(),
                'is_admin'     => $pid === $request->user()->id,
            ]);
        }

        Cache::forget("user_{$request->user()->id}_conversations");

        return response()->json(
            new ConversationResource($conversation->load(['participants', 'latestMessage'])),
            201
        );
    }

    /**
     * Get a single conversation
     */
    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $conversation->load(['participants:id,name,avatar,is_online,last_seen_at', 'latestMessage.user:id,name']);

        return response()->json(new ConversationResource($conversation));
    }

    /**
     * Update conversation (group only)
     */
    public function update(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('manage', $conversation);

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:100',
            'description' => 'sometimes|string|max:500',
        ]);

        $conversation->update($validated);

        return response()->json(new ConversationResource($conversation));
    }

    /**
     * Leave a conversation
     */
    public function leave(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('participate', $conversation);

        $conversation->participants()->detach($request->user()->id);
        Cache::forget("user_{$request->user()->id}_conversations");

        return response()->json(['message' => 'Left conversation']);
    }

    // ---- helpers ----

    private function findDirectConversation(int $userId, int $otherId): ?Conversation
    {
        return Conversation::where('type', 'direct')
            ->whereHas('participants', fn($q) => $q->where('user_id', $userId))
            ->whereHas('participants', fn($q) => $q->where('user_id', $otherId))
            ->first();
    }
}
