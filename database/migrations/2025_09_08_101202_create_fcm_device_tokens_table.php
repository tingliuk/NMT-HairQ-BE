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
        Schema::create('fcm_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // For registered users
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete(); // For anonymous users
            $table->string('device_token', 500); 
            $table->string('device_type')->default('web'); 
            $table->string('app_version')->nullable(); // App version for debugging
            $table->string('device_id')->nullable(); 
            $table->boolean('is_active')->default(true); 
            $table->timestamp('last_used_at')->nullable(); 
            $table->timestamp('expires_at')->nullable(); 
            $table->timestamps();

            $table->unique(['user_id', 'device_token']); 
            $table->unique(['device_token', 'device_id']); // For anonymous users
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fcm_device_tokens');
    }
};
