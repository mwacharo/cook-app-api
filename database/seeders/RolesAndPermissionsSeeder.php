<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'manage users',

            // Cook management
            'view cooks',
            'verify cooks',
            'suspend cooks',
            'manage cook profiles',

            // Booking management
            'view bookings',
            'create bookings',
            'accept bookings',
            'decline bookings',
            'cancel bookings',
            'complete bookings',
            'manage bookings',

            // Payment management
            'view payments',
            'process payments',
            'refund payments',
            'manage payments',

            // Review management
            'view reviews',
            'create reviews',
            'edit reviews',
            'delete reviews',
            'moderate reviews',

            // Analytics and reports
            'view analytics',
            'view cook analytics',
            'view admin analytics',
            'export reports',

            // System management
            'manage system settings',
            'view system logs',
            'manage notifications',

            // Dispute management
            'view disputes',
            'resolve disputes',
            'manage disputes',

            // Content management
            'manage content',
            'moderate content',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions

        // Super Admin Role (all permissions)
        $superAdminRole = Role::create(['name' => 'super-admin']);
        $superAdminRole->givePermissionTo(Permission::all());

        // Admin Role
        $adminRole = Role::create(['name' => 'admin']);
        $adminRole->givePermissionTo([
            'view users',
            'create users',
            'edit users',
            'manage users',
            'view cooks',
            'verify cooks',
            'suspend cooks',
            'view bookings',
            'manage bookings',
            'view payments',
            'manage payments',
            'view reviews',
            'moderate reviews',
            'view analytics',
            'view admin analytics',
            'export reports',
            'view disputes',
            'resolve disputes',
            'manage disputes',
            'manage notifications',
        ]);

        // Cook Role
        $cookRole = Role::create(['name' => 'cook']);
        $cookRole->givePermissionTo([
            'view bookings',
            'accept bookings',
            'decline bookings',
            'complete bookings',
            'manage cook profiles',
            'view reviews',
            'view cook analytics',
        ]);

        // Customer Role
        $customerRole = Role::create(['name' => 'customer']);
        $customerRole->givePermissionTo([
            'view cooks',
            'create bookings',
            'cancel bookings',
            'view bookings',
            'create reviews',
            'edit reviews',
            'delete reviews',
        ]);

        // Support Role (for customer support staff)
        $supportRole = Role::create(['name' => 'support']);
        $supportRole->givePermissionTo([
            'view users',
            'view cooks',
            'view bookings',
            'view payments',
            'view reviews',
            'view disputes',
            'resolve disputes',
        ]);

        $this->command->info('Roles and permissions created successfully!');
        $this->displayRolesAndPermissions();
    }

    private function displayRolesAndPermissions()
    {
        $this->command->line('');
        $this->command->line('🔐 <fg=green>Roles and Permissions Summary:</fg=green>');
        $this->command->line('');

        $roles = Role::with('permissions')->get();

        foreach ($roles as $role) {
            $this->command->line("<fg=yellow>{$role->name}</fg=yellow> ({$role->permissions->count()} permissions)");
            
            if ($role->name === 'super-admin') {
                $this->command->line('  → All permissions');
            } else {
                foreach ($role->permissions->take(5) as $permission) {
                    $this->command->line("  → {$permission->name}");
                }
                if ($role->permissions->count() > 5) {
                    $remaining = $role->permissions->count() - 5;
                    $this->command->line("  → ... and {$remaining} more");
                }
            }
            $this->command->line('');
        }
    }
}