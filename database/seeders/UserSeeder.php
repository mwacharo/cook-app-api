<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Cook;
use App\Models\CookAvailability;
use App\Models\CookDocument;
use Carbon\Carbon;

class UserSeeder extends Seeder
{
    public function run()
    {
        // Create super admin user
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'superadmin@cookconnect.com',
            'phone' => '+254700000000',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'status' => 'active',
            'avatar' => 'https://ui-avatars.com/api/?name=Super+Admin&background=dc2626&color=fff',
        ]);
        $superAdmin->assignRole('super-admin');

        // Create admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@cookconnect.com',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'phone' => '+254700000001',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'status' => 'active',
            'avatar' => 'https://ui-avatars.com/api/?name=Admin+User&background=4f46e5&color=fff',
        ]);
        $admin->assignRole('admin');

        // Create support user
        $support = User::create([
            'name' => 'Support Agent',
            'email' => 'support@cookconnect.com',
            'first_name' => 'Support',
            'last_name' => 'Agent',
            'phone' => '+254700000002',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'status' => 'active',
            'avatar' => 'https://ui-avatars.com/api/?name=Support+Agent&background=059669&color=fff',
        ]);
        $support->assignRole('support');

        // Create sample customers
        $customers = [
            [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'phone' => '+254700001001',
                'location' => 'Nairobi, Kenya',
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
                'phone' => '+254700001002',
                'location' => 'Mombasa, Kenya',
            ],
            [
                'name' => 'Michael Johnson',
                'email' => 'michael@example.com',
                'phone' => '+254700001003',
                'location' => 'Kisumu, Kenya',
            ],
            [
                'name' => 'Sarah Wilson',
                'email' => 'sarah@example.com',
                'phone' => '+254700001004',
                'location' => 'Nakuru, Kenya',
            ],
            [
                'name' => 'David Brown',
                'email' => 'david@example.com',
                'phone' => '+254700001005',
                'location' => 'Eldoret, Kenya',
            ],
        ];

        foreach ($customers as $customerData) {
            $customer = User::create([
                'name' => $customerData['name'],
                'email' => $customerData['email'],
                'phone' => $customerData['phone'],
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'status' => 'active',
                'location' => $customerData['location'],
                'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($customerData['name']) . '&background=random',
                'preferences' => json_encode([
                    'notifications' => [
                        'email' => true,
                        'push' => true,
                        'sms' => false,
                    ],
                    'dietary_restrictions' => [],
                ]),
            ]);
            $customer->assignRole('customer');
        }

        // Create sample cooks
        $cooks = [
            [
                'name' => 'Chef Maria Rodriguez',
                'email' => 'maria@example.com',
                'phone' => '+254700002001',
                'specialties' => ['Italian', 'Mediterranean', 'Pasta'],
                'bio' => 'Professional chef with 8 years experience in Italian cuisine. Specialized in authentic pasta dishes and Mediterranean flavors.',
                'location' => 'Westlands, Nairobi',
                'hourly_rate' => 1500,
            ],
            [
                'name' => 'Chef Ahmed Hassan',
                'email' => 'ahmed@example.com',
                'phone' => '+254700002002',
                'specialties' => ['Middle Eastern', 'Grilled', 'Seafood'],
                'bio' => 'Expert in Middle Eastern cuisine with focus on grilled meats and fresh seafood preparations.',
                'location' => 'Kilimani, Nairobi',
                'hourly_rate' => 1800,
            ],
            [
                'name' => 'Chef Grace Wanjiku',
                'email' => 'grace@example.com',
                'phone' => '+254700002003',
                'specialties' => ['Local Kenyan', 'African', 'Traditional'],
                'bio' => 'Traditional Kenyan cuisine specialist. Expert in ugali, nyama choma, and authentic African dishes.',
                'location' => 'Karen, Nairobi',
                'hourly_rate' => 1200,
            ],
            [
                'name' => 'Chef James Ochieng',
                'email' => 'james@example.com',
                'phone' => '+254700002004',
                'specialties' => ['Continental', 'French', 'Fine Dining'],
                'bio' => 'French-trained chef specializing in continental cuisine and fine dining experiences.',
                'location' => 'Runda, Nairobi',
                'hourly_rate' => 2500,
            ],
            [
                'name' => 'Chef Priya Sharma',
                'email' => 'priya@example.com',
                'phone' => '+254700002005',
                'specialties' => ['Indian', 'Vegetarian', 'Spices'],
                'bio' => 'Indian cuisine expert with deep knowledge of spices and vegetarian cooking.',
                'location' => 'Parklands, Nairobi',
                'hourly_rate' => 1600,
            ],
            [
                'name' => 'Chef Robert Kim',
                'email' => 'robert@example.com',
                'phone' => '+254700002006',
                'specialties' => ['Asian', 'Chinese', 'Thai'],
                'bio' => 'Asian fusion specialist with expertise in Chinese and Thai cuisine.',
                'location' => 'Lavington, Nairobi',
                'hourly_rate' => 2000,
            ],
        ];

        foreach ($cooks as $cookData) {
            $user = User::create([
                'name' => $cookData['name'],
                'email' => $cookData['email'],
                'phone' => $cookData['phone'],
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'status' => 'active',
                'location' => $cookData['location'],
                'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($cookData['name']) . '&background=random',
            ]);

            // Assign cook role
            $user->assignRole('cook');

            // Create cook profile
            $cook = Cook::create([
                'user_id' => $user->id,
                'bio' => $cookData['bio'],
                'specialties' => $cookData['specialties'],
                'cuisines' => $cookData['specialties'],
                'hourly_rate' => $cookData['hourly_rate'],
                'minimum_hours' => 3,
                'maximum_hours' => 10,
                'service_radius_km' => 15,
                'experience_years' => rand(3, 15),
                'verification_status' => 'verified',
                'rating' => round(rand(40, 50) / 10, 1),
                'total_bookings' => rand(10, 100),
                'settings' => json_encode([
                    'auto_accept' => false,
                    'advance_booking_days' => 14,
                    'cancellation_policy' => 'moderate',
                    'instant_booking' => false,
                ]),
            ]);

            // Add cook availability
            $this->addCookAvailability($cook);
            
            // Add cook documents
            $this->addCookDocuments($cook);
        }

        $this->command->info('✅ Users created with Spatie roles assigned!');
    }

    private function addCookAvailability($cook)
    {
        // Map day names to numbers: Monday=1, ..., Sunday=7
        $days = [
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6,
            'sunday' => 7,
        ];
        
        foreach ($days as $dayName => $dayNumber) {
            if (rand(1, 10) <= 8) {
                CookAvailability::create([
                    'cook_id' => $cook->id,
                    'day_of_week' => $dayNumber,
                    'start_time' => '08:00',
                    'end_time' => '20:00',
                    'is_available' => true,
                ]);
            }
        }

        for ($i = 1; $i <= 30; $i++) {
            $date = Carbon::now()->addDays($i);
            
            if (rand(1, 10) <= 1) {
                CookAvailability::create([
                    'cook_id' => $cook->id,
                    'specific_date' => $date,
                    'start_time' => '10:00',
                    'end_time' => '18:00',
                    'is_available' => rand(0, 1),
                ]);
            }
        }
    }

    private function addCookDocuments($cook)
    {
        $documents = [
            [
                'type' => 'national_id',
                'file_path' => 'documents/cooks/' . $cook->id . '/national_id.pdf',
                'status' => 'verified',
            ],
            [
                'type' => 'certificate',
                'file_path' => 'documents/cooks/' . $cook->id . '/certificate.pdf',
                'status' => 'verified',
            ],
            [
                'type' => 'health_certificate',
                'file_path' => 'documents/cooks/' . $cook->id . '/health_cert.pdf',
                'status' => 'verified',
            ],
        ];

        foreach ($documents as $doc) {
            CookDocument::create([
                'cook_id' => $cook->id,
                'type' => $doc['type'],
                'file_path' => $doc['file_path'],
                'status' => $doc['status'],
                'verified_at' => now(),
            ]);
        }
    }
}