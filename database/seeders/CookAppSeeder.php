<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Cook;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Payment;
use App\Models\Notification;
use App\Models\SystemConfig;
use App\Models\CookAvailability;
use App\Models\CookDocument;
use App\Models\PaymentMethod;
use App\Models\Dispute;
use App\Models\ServiceType;

class CookAppSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            SystemConfigSeeder::class,
            CookSeeder::class,
            ServiceTypeSeeder::class,
            BookingSeeder::class,
            ReviewSeeder::class,
            DisputeSeeder::class,
            PaymentSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}

class SystemConfigSeeder extends Seeder
{
    public function run()
    {
        $configs = [
            // App settings
            ['key' => 'app_name', 'value' => 'CookConnect', 'type' => 'string', 'is_public' => true],
            ['key' => 'app_version', 'value' => '1.0.0', 'type' => 'string', 'is_public' => true],
            ['key' => 'maintenance_mode', 'value' => false, 'type' => 'boolean', 'is_public' => true],
            ['key' => 'registration_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => true],
            
            // Business settings
            ['key' => 'platform_commission', 'value' => 15.0, 'type' => 'float', 'is_public' => false],
            ['key' => 'minimum_booking_amount', 'value' => 500.0, 'type' => 'float', 'is_public' => true],
            ['key' => 'maximum_booking_amount', 'value' => 50000.0, 'type' => 'float', 'is_public' => true],
            ['key' => 'cancellation_window_hours', 'value' => 24, 'type' => 'integer', 'is_public' => true],
            ['key' => 'cook_payout_delay_days', 'value' => 3, 'type' => 'integer', 'is_public' => false],
            
            // Payment settings
            ['key' => 'payment_methods', 'value' => json_encode(['mpesa', 'stripe', 'flutterwave']), 'type' => 'json', 'is_public' => true],
            ['key' => 'currency', 'value' => 'KES', 'type' => 'string', 'is_public' => true],
            ['key' => 'mpesa_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => true],
            ['key' => 'stripe_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => true],
            ['key' => 'flutterwave_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => true],
            
            // Notification settings
            ['key' => 'push_notifications_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => false],
            ['key' => 'email_notifications_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => false],
            ['key' => 'sms_notifications_enabled', 'value' => true, 'type' => 'boolean', 'is_public' => false],
            
            // File upload settings
            ['key' => 'max_file_size_mb', 'value' => 10, 'type' => 'integer', 'is_public' => true],
            ['key' => 'allowed_file_types', 'value' => json_encode(['jpg', 'jpeg', 'png', 'pdf']), 'type' => 'json', 'is_public' => true],
            
            // Contact information
            ['key' => 'support_email', 'value' => 'support@cookconnect.com', 'type' => 'string', 'is_public' => true],
            ['key' => 'support_phone', 'value' => '+254700000000', 'type' => 'string', 'is_public' => true],
        ];

        foreach ($configs as $config) {
            SystemConfig::updateOrCreate(
                ['key' => $config['key']],
                [
                    'value' => $config['value'],
                    'type' => $config['type'],
                    'is_public' => $config['is_public'],
                ]
            );
        }
    }
}


class BookingSeeder extends Seeder
{
    public function run()
    {
        $customers = User::role('customer')->get();
        $cooks = Cook::with('user')->get();

        $statuses = ['pending', 'accepted', 'in_progress', 'completed', 'cancelled'];
        $services = [
            'Home Cooking',
            'Event Catering',
            'Meal Prep',
            'Cooking Lessons',
            'Private Dinner',
            'Birthday Party',
            'Corporate Event',
            'Wedding Catering',
        ];

        foreach ($customers as $customer) {
            // Create 2-5 bookings per customer
            $bookingCount = rand(2, 5);
            
            for ($i = 0; $i < $bookingCount; $i++) {
                $cook = $cooks->random();
                $status = $statuses[array_rand($statuses)];
                $startDate = Carbon::now()->addDays(rand(-30, 30));
                $hours = rand(3, 8);
                $totalAmount = $cook->hourly_rate * $hours;


                   $serviceTypeName = $services[array_rand($services)];
                    $serviceType = \App\Models\ServiceType::where('name', $serviceTypeName)->first();
                    $serviceTypeId = $serviceType ? $serviceType->id : null;

                $booking = Booking::create([
                    'reference' => 'BK' . strtoupper(Str::random(8)),
                    'customer_id' => $customer->id,
                    'cook_id' => $cook->id,
                 
                    'service_type_id' => $serviceTypeId,
                    'service_date' => $startDate,
                    'service_time' => $startDate->format('H:i'),
                    'duration_hours' => $hours,
                    'guest_count' => rand(2, 12),
                    'location' => $customer->location,
                    'special_requests' => $this->getRandomSpecialRequest(),
                    'dietary_requirements' => $this->getRandomDietaryRequirements(),
                    'total_amount' => $totalAmount,
                    'platform_fee' => $totalAmount * 0.15,
                    'cook_earnings' => $totalAmount * 0.85,
                    // 'status' => $status,
                    'notes' => 'Sample booking created by seeder',
                ]);

                // Add payment record for non-pending bookings
                if ($status !== 'pending') {
                    // Payment::create([
                    //     'booking_id' => $booking->id,
                    //     // 'user_id' => $customer->id,
                    //     'amount' => $totalAmount,
                    //     'currency' => 'KES',
                    //     'payment_method' => $this->getRandomPaymentMethod(),
                    //     'status' => match ($status) {
                    //         'accepted' => 'initiated',
                    //         'in_progress' => 'processing',
                    //         'completed' => 'completed',
                    //         'cancelled' => 'refunded',
                    //         default => 'failed',
                    //     },
                    //     'reference' => 'PAY' . strtoupper(Str::random(10)),
                    //     'gateway_reference' => strtoupper(Str::random(12)),
                    //     'transaction_id' => 'TXN' . strtoupper(Str::random(14)),
                    //     'processed_at' => $startDate->subHours(rand(1, 24)),
                    // ]);
                }
            }
        }
    }


    private function getRandomSpecialRequest()
    {
        $requests = [
            'Please bring your own cooking utensils',
            'Gluten-free preparation required',
            'Kid-friendly menu preferred',
            'Spicy food welcome',
            'Traditional preparation methods',
            'Organic ingredients only',
            'Quick cleanup needed',
            null, // Some bookings have no special requests
        ];

        return $requests[array_rand($requests)];
    }

    private function getRandomDietaryRequirements()
    {
        $requirements = [
            json_encode(['vegetarian']),
            json_encode(['vegan']),
            json_encode(['gluten-free']),
            json_encode(['dairy-free']),
            json_encode(['nut-free']),
            json_encode(['halal']),
            json_encode(['vegetarian', 'gluten-free']),
            json_encode([]), // No restrictions
        ];

        return $requirements[array_rand($requirements)];
    }

    private function getRandomPaymentMethod()
    {
        $methods = ['mpesa', 'stripe', 'flutterwave'];
        return $methods[array_rand($methods)];
    }
}

class ReviewSeeder extends Seeder
{
    public function run()
    {
        $completedBookings = Booking::where('status', 'completed')->get();

        foreach ($completedBookings as $booking) {
            // 80% chance of having a review
            if (rand(1, 10) <= 8) {
                Review::create([
                    'booking_id' => $booking->id,
                    'customer_id' => $booking->customer_id,
                    'cook_id' => $booking->cook_id,
                    'rating' => rand(3, 5), // Mostly positive reviews
                    'comment' => $this->getRandomReviewComment(),
                    'is_featured' => rand(1, 10) === 1, // 10% chance of being featured
                ]);
            }
        }
    }

    private function getRandomReviewComment()
    {
        $comments = [
            'Excellent cooking skills! The food was delicious and presentation was perfect.',
            'Very professional and punctual. Will definitely book again.',
            'Amazing experience! The chef was knowledgeable and friendly.',
            'Good food quality and reasonable pricing. Recommended.',
            'Outstanding service. The meal exceeded our expectations.',
            'Professional chef with great attention to detail.',
            'Delicious food and clean cooking. Very satisfied.',
            'Great cooking skills and wonderful personality.',
            'The food was tasty and well-prepared. Good value for money.',
            'Highly skilled chef. The entire experience was wonderful.',
        ];

        return $comments[array_rand($comments)];
    }
}

class PaymentSeeder extends Seeder
{
    public function run()
    {
        $customers = User::role('customer')->get();
        
        // Create saved payment methods for some customers
        foreach ($customers->take(3) as $customer) {
            PaymentMethod::create([
                // 'user_id' => $customer->id,
                'type' => 'card',
                'provider' => 'stripe',
                'last_four' => str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                'brand' => ['visa', 'mastercard'][array_rand(['visa', 'mastercard'])],
                'is_default' => true,
                'gateway_payment_method_id' => 'pm_' . Str::random(24),
            ]);
        }

        // Create some failed payments
        $failedBookings = Booking::where('status', 'pending')->take(2)->get();
        
        foreach ($failedBookings as $booking) {
            Payment::create([
                'booking_id' => $booking->id,
                'user_id' => $booking->customer_id,
                'amount' => $booking->total_amount,
                'currency' => 'KES',
                'payment_method' => 'stripe',
                'status' => 'failed',
                'reference' => 'PAY' . strtoupper(Str::random(10)),
                'failure_reason' => 'Insufficient funds',
                'processed_at' => now(),
            ]);
        }
    }
}

class NotificationSeeder extends Seeder
{
    public function run()
    {
        $users = User::all();
        
        $notificationTypes = [
            'booking_created',
            'booking_accepted',
            'booking_declined',
            'booking_completed',
            'payment_received',
            'review_received',
            'profile_verified',
            'system_announcement',
        ];

        $titles = [
            'booking_created' => 'New Booking Request',
            'booking_accepted' => 'Booking Confirmed',
            'booking_declined' => 'Booking Declined',
            'booking_completed' => 'Service Completed',
            'payment_received' => 'Payment Received',
            'review_received' => 'New Review',
            'profile_verified' => 'Profile Verified',
            'system_announcement' => 'System Update',
        ];

        $messages = [
            'booking_created' => 'You have received a new booking request.',
            'booking_accepted' => 'Your booking has been confirmed by the cook.',
            'booking_declined' => 'Your booking request was declined.',
            'booking_completed' => 'Your cooking service has been completed.',
            'payment_received' => 'Payment has been processed successfully.',
            'review_received' => 'You have received a new review.',
            'profile_verified' => 'Your profile has been verified.',
            'system_announcement' => 'New features and improvements available.',
        ];

        foreach ($users as $user) {
            $notificationCount = rand(3, 8);
            
            for ($i = 0; $i < $notificationCount; $i++) {
                $type = $notificationTypes[array_rand($notificationTypes)];
                
                Notification::create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'title' => $titles[$type],
                    'message' => $messages[$type],
                    'data' => json_encode([
                        'action_url' => '/bookings',
                        'booking_id' => rand(1, 50),
                    ]),
                    'read_at' => rand(1, 10) <= 6 ? now()->subDays(rand(1, 5)) : null, // 60% read
                    'created_at' => now()->subDays(rand(1, 30)),
                ]);
            }
        }
    }
}

class DisputeSeeder extends Seeder
{
    public function run()
    {
        $completedBookings = Booking::where('status', 'completed')->take(3)->get();
        
        $reasons = [
            'Service not as described',
            'Cook arrived late',
            'Poor food quality',
            'Unprofessional behavior',
            'Incomplete service',
        ];

        foreach ($completedBookings as $booking) {
            Dispute::create([
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'cook_id' => $booking->cook_id,
                'reason' => $reasons[array_rand($reasons)],
                'description' => 'Detailed description of the dispute issue that occurred during the booking.',
                'status' => ['open', 'investigating', 'resolved'][array_rand(['open', 'investigating', 'resolved'])],
                'priority' => ['low', 'medium', 'high'][array_rand(['low', 'medium', 'high'])],
            ]);
        }
    }
}