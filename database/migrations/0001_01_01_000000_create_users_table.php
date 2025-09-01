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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('first_name', 50)->nullable()->index();
            $table->string('last_name', 50)->nullable()->index();
            $table->string('email')->unique()->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('location', 255)->nullable()->index();
            $table->string('avatar', 255)->nullable();
            $table->string('phone', 20)->unique()->nullable()->index();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_url')->nullable();
            $table->enum('status', ['active', 'suspended', 'banned'])->default('active')->index();
            $table->json('preferences')->nullable();
            $table->timestamp('last_active_at')->nullable()->index();
            $table->string('remember_token')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes for performance
            $table->index(['email_verified_at', 'status']);
            $table->index(['created_at', 'status']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
