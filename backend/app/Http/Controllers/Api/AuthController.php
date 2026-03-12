<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\TwoFactorRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * @OA\Tag(name="Authentication", description="Auth endpoints")
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactorService
    ) {}

    /**
     * @OA\Post(
     *   path="/api/auth/register",
     *   summary="Register a new user",
     *   tags={"Authentication"},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"name","email","password","password_confirmation"},
     *       @OA\Property(property="name", type="string", example="John Doe"),
     *       @OA\Property(property="email", type="string", example="john@example.com"),
     *       @OA\Property(property="password", type="string", minLength=8),
     *       @OA\Property(property="password_confirmation", type="string")
     *     )
     *   ),
     *   @OA\Response(response=201, description="User created successfully")
     * )
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'locale'   => $request->locale ?? 'en',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => new UserResource($user),
            'token'   => $token,
        ], 201);
    }

    /**
     * @OA\Post(
     *   path="/api/auth/login",
     *   summary="Login user",
     *   tags={"Authentication"},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"email","password"},
     *       @OA\Property(property="email", type="string"),
     *       @OA\Property(property="password", type="string")
     *     )
     *   ),
     *   @OA\Response(response=200, description="Login successful"),
     *   @OA\Response(response=422, description="Invalid credentials")
     * )
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // If 2FA is enabled, return a temporary token requiring 2FA verification
        if ($user->two_factor_enabled) {
            $tempToken = $user->createToken('2fa_pending', ['2fa-pending'], now()->addMinutes(10))->plainTextToken;

            return response()->json([
                'two_factor_required' => true,
                'temp_token'          => $tempToken,
            ]);
        }

        $user->setOnline();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user'    => new UserResource($user),
            'token'   => $token,
        ]);
    }

    /**
     * Verify 2FA OTP and complete login
     */
    public function verifyTwoFactor(TwoFactorRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->twoFactorService->verify($user, $request->otp)) {
            return response()->json(['message' => 'Invalid OTP code'], 422);
        }

        // Revoke the temp token and issue real one
        $user->currentAccessToken()->delete();
        $user->setOnline();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Two-factor authentication successful',
            'user'    => new UserResource($user),
            'token'   => $token,
        ]);
    }

    /**
     * Enable 2FA: generate QR code secret
     */
    public function enableTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();
        $qrData = $this->twoFactorService->generateSecret($user);

        return response()->json($qrData);
    }

    /**
     * Confirm and activate 2FA
     */
    public function confirmTwoFactor(TwoFactorRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->twoFactorService->verify($user, $request->otp)) {
            return response()->json(['message' => 'Invalid OTP code'], 422);
        }

        $user->update(['two_factor_enabled' => true]);

        return response()->json(['message' => 'Two-factor authentication enabled']);
    }

    /**
     * Disable 2FA
     */
    public function disableTwoFactor(TwoFactorRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->twoFactorService->verify($user, $request->otp)) {
            return response()->json(['message' => 'Invalid OTP code'], 422);
        }

        $user->update([
            'two_factor_enabled' => false,
            'two_factor_secret'  => null,
        ]);

        return response()->json(['message' => 'Two-factor authentication disabled']);
    }

    /**
     * Logout and revoke token
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->setOffline();
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(new UserResource($request->user()));
    }
}
