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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->foreignId('reviewer_id')->constrained('users'); // who wrote the review
            $table->foreignId('reviewee_id')->constrained('users'); // who is being reviewed
            $table->enum('reviewer_type', ['client', 'cook'])->index();
            $table->unsignedTinyInteger('rating')->index(); // stars
            $table->text('comment')->nullable();
            $table->json('criteria_ratings')->nullable(); // e.g. {'cleanliness': 5, 'punctuality': 4, 'taste': 5}
            $table->boolean('is_visible')->default(true)->index();
            $table->boolean('is_verified')->default(false)->index();
            $table->timestamps();

            // Prevent duplicate reviews for same booking/reviewer
            $table->unique(['booking_id', 'reviewer_id']);
            
            // Performance indexes
            $table->index(['reviewee_id', 'reviewer_type', 'is_visible', 'rating']);
            $table->index(['created_at', 'is_visible']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
