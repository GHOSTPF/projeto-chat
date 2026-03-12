<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Services\ElasticsearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(name="Users", description="User CRUD operations")
 */
class UserController extends Controller
{
    public function __construct(
        private readonly ElasticsearchService $search
    ) {}

    /**
     * @OA\Get(path="/api/users", tags={"Users"}, summary="List users", security={{"sanctum":{}}})
     */
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->when($request->get('q'), fn($q, $term) =>
                $q->where('name', 'ilike', "%{$term}%")
                  ->orWhere('email', 'ilike', "%{$term}%")
            )
            ->where('id', '!=', $request->user()->id)
            ->select(['id','name','email','avatar','is_online','last_seen_at'])
            ->paginate(20);

        return response()->json(UserResource::collection($users)->response()->getData(true));
    }

    /**
     * @OA\Get(path="/api/users/search", tags={"Users"}, summary="Search users via Elasticsearch", security={{"sanctum":{}}})
     */
    public function search(Request $request): JsonResponse
    {
        $results = $this->search->searchUsers($request->get('q'));
        return response()->json(['data' => $results]);
    }

    /**
     * @OA\Get(path="/api/users/{id}", tags={"Users"}, summary="Get user profile", security={{"sanctum":{}}})
     */
    public function show(User $user): JsonResponse
    {
        return response()->json(new UserResource($user));
    }

    /**
     * Update authenticated user's profile
     *
     * @OA\Put(path="/api/users/me", tags={"Users"}, summary="Update own profile", security={{"sanctum":{}}})
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'   => 'sometimes|string|max:100',
            'bio'    => 'sometimes|string|max:500',
            'locale' => 'sometimes|in:en,pt,es',
        ]);

        $user->update($validated);

        return response()->json(new UserResource($user));
    }

    /**
     * Upload avatar
     */
    public function avatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,webp|max:2048',
        ]);

        $user = $request->user();

        // Delete old avatar if it exists
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        return response()->json(['avatar_url' => Storage::url($path)]);
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => 'required',
            'password'         => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        return response()->json(['message' => 'Password updated successfully']);
    }

    /**
     * Delete own account (soft delete)
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => 'required']);
        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Password is incorrect'], 422);
        }

        $user->tokens()->delete();
        $user->setOffline();
        $user->delete();

        return response()->json(['message' => 'Account deleted']);
    }
}
