<?php
// Authentication Service
namespace App\Services;

use App\Models\User;
use App\Models\DeviceToken;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Register new user with role assignment
     */
    public function register(array $userData): User
    {
        $user = User::create([
            'first_name' => $userData['first_name'],
            'last_name' => $userData['last_name'],
            'email' => $userData['email'],
            'phone' => $userData['phone'] ?? null,
            'password' => Hash::make($userData['password'])
        ]);

        // Assign role based on user type
        if ($userData['user_type'] === 'cook') {
            $user->assignRole('cook');
            
            // Create basic cook profile
            $user->cook()->create([
                'bio' => '',
                'cuisines' => [],
                'base_rate' => 0,
                'hourly_rate' => 0,
                'verification_status' => 'pending'
            ]);
        } else {
            $user->assignRole('client');
        }

        return $user;
    }

    /**
     * Handle device token registration/update
     */
    public function registerDeviceToken(User $user, string $token, string $platform): DeviceToken
    {
        return $user->deviceTokens()->updateOrCreate(
            ['token' => $token],
            [
                'platform' => $platform,
                'is_active' => true,
                'last_used_at' => now()
            ]
        );
    }
}