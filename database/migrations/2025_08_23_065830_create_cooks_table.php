<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('bio')->nullable();
            // $table->json('cuisines');
                        $table->json('cuisines')->nullable(); // Add cuisines field

            $table->json('specialties')->nullable();
            $table->decimal('hourly_rate', 10, 2)->default(0.00);
            $table->unsignedTinyInteger('minimum_hours')->default(3);
            $table->unsignedTinyInteger('maximum_hours')->default(10);
            $table->unsignedTinyInteger('service_radius_km')->default(15);
            $table->unsignedTinyInteger('experience_years')->default(3);
            $table->enum('verification_status', ['pending', 'verified', 'rejected', 'suspended'])
                  ->default('verified')->index();
            $table->decimal('rating', 3, 1)->default(4.0);
            $table->unsignedInteger('total_bookings')->default(10)->index();
            $table->decimal('base_rate', 10, 2)->nullable();
            $table->string('location')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0.00)->index();
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('booking_count')->default(0)->index();
            $table->json('documents')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->boolean('is_available')->default(true)->index();
            $table->json('settings')->nullable();
            $table->timestamps();

            // $table->spatialIndex('location'); // Removed because 'location' is now a string
            $table->index(['verification_status', 'is_available', 'rating_avg']);
            $table->index(['service_radius_km', 'is_available']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cooks');
    }
};
