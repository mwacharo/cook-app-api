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
        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->string('dispute_id', 20)->unique(); // Human-readable ID
            $table->foreignId('booking_id')->constrained();
            $table->foreignId('raised_by')->constrained('users');
            $table->enum('type', ['no_show', 'quality', 'payment', 'safety', 'other'])->index();
            $table->string('subject', 100);
            $table->text('description');
            $table->json('evidence')->nullable(); // File paths, screenshots
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed'])->default('open')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users'); // Admin
            $table->text('resolution')->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['raised_by', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};
