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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->foreignId('user_id')->nullable(); // Added, nullable
            $table->enum('provider', ['mpesa', 'stripe', 'flutterwave', 'paypal'])->index();
            $table->string('transaction_id')->nullable()->unique(); // Provider's transaction ID
            $table->string('reference', 64)->unique(); // Our internal reference
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->enum('status', [
            'initiated', 'pending', 'processing', 'paid', 'failed', 
            'cancelled', 'refunded', 'partial_refund'
            ])->default('initiated')->index();
            $table->enum('type', ['payment', 'refund', 'payout'])->default('payment')->index();
            $table->string('payment_method')->nullable(); // Added, nullable
            $table->string('failure_reason')->nullable(); // Added, nullable
            $table->json('provider_response')->nullable(); // Webhook data
            $table->json('metadata')->nullable(); // Additional data
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('processed_at')->nullable(); // Added, nullable
            $table->string('gateway_reference')->nullable()->index(); // Added, nullable, indexed
            $table->timestamps();

            // Indexes for payment tracking
            $table->index(['booking_id', 'status', 'type']);
            $table->index(['provider', 'status', 'created_at']);
            $table->index(['reference', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
