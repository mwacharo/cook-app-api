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
        Schema::create('cook_availabilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cook_id');
            // Store day_of_week as integer: 0=Sunday, 1=Monday, ..., 6=Saturday.
            $table->tinyInteger('day_of_week')->nullable();
            $table->dateTime('specific_date')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->foreign('cook_id')->references('id')->on('cooks')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cook_availabilities');
    }
};
