<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Check if we're in production to prevent accidental seeding
        if (app()->environment('production')) {
            $this->command->error('Cannot run seeders in production environment!');
            return;
        }

        $this->command->info('🌱 Starting database seeding...');

        // Call the comprehensive cook app seeder
        $this->call([
            RolesAndPermissionsSeeder::class,
            UserSeeder::class,
            CookAppSeeder::class,
        ]);

        // Create additional test users if needed
        // $this->createTestUsers();

        $this->command->info('✅ Database seeding completed successfully!');
        $this->displayLoginCredentials();
    }

    /**
     * Create additional test users for development
     */
    // private function createTestUsers(): void
    // {
    //     // Create a specific test user (if not already created)
    //     if (!User::where('email', 'test@example.com')->exists()) {
    //         User::factory()->create([
    //             'name' => 'Test User',
    //             'email' => 'test@example.com',
    //             'phone' => '+254700000000',
    //             'email_verified_at' => now(),
    //             'password' => Hash::make('password'),
    //             // 'role' => 'customer',
    //             'status' => 'active',
    //             // 'location' => 'Nairobi, Kenya',
    //             'avatar' => 'https://ui-avatars.com/api/?name=Test+User&background=6366f1&color=fff',
    //         ]);

    //         $this->command->info('📝 Test user created: test@example.com');
    //     }

    //     // Create additional factory users for testing (optional)
    //     if ($this->command->confirm('Create 10 additional random users?', false)) {
    //         User::factory(10)->create([
    //             'role' => 'customer',
    //             'status' => 'active',
    //             'email_verified_at' => now(),
    //         ]);
            
    //         $this->command->info('👥 Created 10 additional random users');
    //     }
    // }

    /**
     * Display login credentials for testing
     */
    private function displayLoginCredentials(): void
    {
        $this->command->line('');
        $this->command->line('🔑 <fg=green>Login Credentials for Testing:</fg=green>');
        $this->command->line('');
        
        $this->command->table(
            ['Role', 'Email', 'Password', 'Description'],
            [
                ['Admin', 'admin@cookconnect.com', 'password', 'Full system access'],
                ['Cook', 'maria@example.com', 'password', 'Italian cuisine specialist'],
                ['Cook', 'ahmed@example.com', 'password', 'Middle Eastern cuisine'],
                ['Cook', 'grace@example.com', 'password', 'Traditional Kenyan food'],
                ['Customer', 'john@example.com', 'password', 'Sample customer account'],
                ['Customer', 'jane@example.com', 'password', 'Sample customer account'],
                ['Test User', 'test@example.com', 'password', 'Generic test account'],
            ]
        );

        $this->command->line('');
        $this->command->line('🏠 <fg=yellow>Sample Data Created:</fg=yellow>');
        $this->command->line('• System configurations');
        $this->command->line('• 6 Professional cooks with different specialties');
        $this->command->line('• 5 Customer accounts');
        $this->command->line('• Multiple bookings with various statuses');
        $this->command->line('• Reviews and ratings');
        $this->command->line('• Payment records');
        $this->command->line('• Notifications');
        $this->command->line('• Cook availability schedules');
        $this->command->line('• Document verification records');
        
        $this->command->line('');
        $this->command->info('💡 Tip: Use these accounts to test different user roles and functionalities.');
    }
}