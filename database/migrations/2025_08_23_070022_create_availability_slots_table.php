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
        Schema::create('availability_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cook_id')->constrained()->cascadeOnDelete();
            $table->datetime('start_at')->index();
            $table->datetime('end_at')->index();
            $table->boolean('is_recurring')->default(false);
            $table->enum('weekday', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
                  ->nullable()->index(); // For recurring slots
            $table->enum('status', ['available', 'booked', 'blocked'])->default('available')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Composite indexes for availability queries
            $table->index(['cook_id', 'start_at', 'end_at', 'status']);
            $table->index(['cook_id', 'weekday', 'is_recurring']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('availability_slots');
    }
};
