<?php

namespace App\Http\Controllers;


use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    /**
     * Register new user
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $userData = $request->validated();
            $userData['password'] = Hash::make($userData['password']);

            $user = User::create($userData);

            // Create device token for push notifications
            if ($request->filled('device_token')) {
                $user->deviceTokens()->create([
                    'token' => $request->device_token,
                    'platform' => $request->get('platform', 'android')
                ]);
            }

            $token = $user->createToken('auth-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Registration successful',
                'data' => [
                    'user' => new UserResource($user),
                    'token' => $token,
                    'token_type' => 'Bearer'
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Login user
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only(['email', 'password']);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Account is suspended'
            ], 403);
        }

        // Revoke old tokens (optional - for security)
        $user->tokens()->delete();

        $token = $user->createToken('auth-token')->plainTextToken;

        // Update device token if provided
        if ($request->filled('device_token')) {
            $user->deviceTokens()->updateOrCreate(
                ['token' => $request->device_token],
                [
                    'platform' => $request->get('platform', 'android'),
                    'is_active' => true,
                    'last_used_at' => now()
                ]
            );
        }

        $user->markAsActive();

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => new UserResource($user->load('cook')),
                'token' => $token,
                'token_type' => 'Bearer'
            ]
        ]);
    }

    /**
     * Get authenticated user profile
     */
    public function me(): JsonResponse
    {
        $user = auth()->user()->load([
            'cook:id,user_id,rating_avg,booking_count,verification_status',
            'deviceTokens:id,user_id,platform,is_active'
        ]);

        return response()->json([
            'success' => true,
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $request->validate([
            'first_name' => 'sometimes|string|max:50',
            'last_name' => 'sometimes|string|max:50',
            'phone' => 'sometimes|string|max:20|unique:users,phone,' . auth()->id(),
            'avatar_url' => 'sometimes|url',
            'preferences' => 'sometimes|array'
        ]);

        $user = auth()->user();
        $user->update($request->only([
            'first_name', 'last_name', 'phone', 'avatar_url', 'preferences'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => new UserResource($user->fresh())
        ]);
    }

    /**
     * Logout user
     */
    public function logout(Request $request): JsonResponse
    {
        // Deactivate device token
        if ($request->filled('device_token')) {
            auth()->user()->deviceTokens()
                ->where('token', $request->device_token)
                ->update(['is_active' => false]);
        }

        // Revoke current token
        auth()->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful'
        ]);
    }
}
