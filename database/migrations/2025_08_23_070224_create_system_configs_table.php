<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // public function up(): void
    // {
    //     Schema::create('system_configs', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('key', 100)->unique();
    //         $table->text('value');
    //         $table->string('type', 20)->default('string');
    //         $table->text('description')->nullable();
    //         $table->boolean('is_public')->default(false);
    //         $table->boolean('is_active')->default(true); // Added column to enable/disable config
    //         $table->timestamps();
    //     });

    //     // Insert default configurations
    //     DB::table('system_configs')->insert([
    //         [
    //             'key' => 'platform_fee_percent',
    //             'value' => '10',
    //             'type' => 'integer',
    //             'description' => 'Platform commission percentage',
    //             'is_public' => true,
    //             'is_active' => true
    //         ],
    //         [
    //             'key' => 'max_service_radius_km',
    //             'value' => '50',
    //             'type' => 'integer',
    //             'description' => 'Maximum service radius in kilometers',
    //             'is_public' => true,
    //             'is_active' => true
    //         ],
    //         [
    //             'key' => 'booking_auto_expire_minutes',
    //             'value' => '120',
    //             'type' => 'integer',
    //             'description' => 'Auto-expire pending bookings after X minutes',
    //             'is_public' => false,
    //             'is_active' => true
    //         ],
    //         [
    //             'key' => 'supported_cuisines',
    //             'value' => '["italian", "mexican", "asian", "american", "mediterranean", "indian", "french", "thai", "japanese", "middle_eastern"]',
    //             'type' => 'json',
    //             'description' => 'Supported cuisine types',
    //             'is_public' => true,
    //             'is_active' => true
    //         ],
    //     ]);
    // }



      public function up()
    {
        Schema::create('system_configs', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique(); // 'platform_fee_percent', 'max_service_radius'
            $table->text('value'); // JSON or string value
            $table->string('type', 20)->default('string'); // string, json, boolean, integer
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false); // Can be accessed by frontend
            $table->timestamps();
        });

        // Insert default configurations
        DB::table('system_configs')->insert([
            ['key' => 'platform_fee_percent', 'value' => '10', 'type' => 'integer', 'description' => 'Platform commission percentage', 'is_public' => true],
            ['key' => 'max_service_radius_km', 'value' => '50', 'type' => 'integer', 'description' => 'Maximum service radius in kilometers', 'is_public' => true],
            ['key' => 'booking_auto_expire_minutes', 'value' => '120', 'type' => 'integer', 'description' => 'Auto-expire pending bookings after X minutes', 'is_public' => false],
            ['key' => 'supported_cuisines', 'value' => '["italian", "mexican", "asian", "american", "mediterranean", "indian", "french", "thai", "japanese", "middle_eastern"]', 'type' => 'json', 'description' => 'Supported cuisine types', 'is_public' => true],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_configs');
    }
};
