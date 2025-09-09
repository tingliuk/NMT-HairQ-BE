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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // For registered users
            $table->foreignId('queue_entry_id')->nullable()->constrained()->nullOnDelete(); 
            $table->string('phone')->nullable(); // For SMS notifications
            $table->string('email')->nullable(); // For email notifications
            $table->string('device_token')->nullable(); // For push notifications
            
            $table->enum('type', [
                'queue_position_update',
                'your_turn',
                'appointment_reminder',
                'appointment_confirmation',
                'service_completed',
                'queue_cancelled',
                'general'
            ]);
            
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable(); // Additional data for the notification
            
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            
            $table->enum('status', ['pending', 'sent', 'delivered', 'failed'])->default('pending');
            $table->enum('channel', ['in_app', 'push', 'sms', 'email'])->default('in_app');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

