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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 10)->unique()->default('BK00000000')->nullable();

            // Readable booking reference
            $table->string('code', 12)->unique()->index()->nullable();

            // Foreign keys
            $table->foreignId('customer_id')->nullable()->constrained('users');
            $table->foreignId('cook_id')->nullable()->constrained();
            $table->foreignId('service_type_id')->nullable()->constrained('service_types');

            // Location details
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable()->index();
            $table->decimal('longitude', 10, 7)->nullable()->index();

            // Timing
            $table->dateTime('start_at')->nullable()->index();
            $table->dateTime('end_at')->nullable()->index();
            $table->dateTime('requested_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            // Status management
            $table->enum('status', [
            'pending', 'accepted', 'in_progress', 'completed', 
            'cancelled_by_client', 'cancelled_by_cook', 'expired', 'disputed'
            ])->default('pending')->index()->nullable();

            // Pricing breakdown
            $table->decimal('subtotal', 10, 2)->nullable();
            $table->decimal('platform_fee', 10, 2)->default(0)->nullable();
            $table->decimal('tax', 10, 2)->default(0)->nullable();
            $table->decimal('total', 10, 2)->index()->nullable();
            $table->string('currency', 3)->default('USD')->nullable();

            // Meal requirements
            $table->json('menu_items')->nullable(); // Requested dishes/courses
            $table->unsignedTinyInteger('guest_count')->default(1)->nullable();
            $table->text('special_instructions')->nullable();

            // Added missing variables
            $table->date('service_date')->nullable();
            $table->string('service_time', 20)->nullable();
            $table->unsignedTinyInteger('duration_hours')->nullable();
            $table->string('location', 255)->nullable();
            $table->text('special_requests')->nullable();
            $table->text('dietary_requirements')->nullable();
            $table->decimal('total_amount', 10, 2)->nullable();
            $table->decimal('cook_earnings', 10, 2)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Performance indexes
            $table->index(['customer_id', 'status', 'start_at']);
            $table->index(['cook_id', 'status', 'start_at']);
            $table->index(['start_at', 'status']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
