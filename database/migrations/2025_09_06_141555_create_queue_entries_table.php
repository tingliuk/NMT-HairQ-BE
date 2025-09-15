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
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete(); // Allow anonymous customers
            $table->foreignId('barber_id')->nullable()->constrained('barbers')->nullOnDelete(); // Assigned barber
            
            // Service information
            $table->json('services');

            // Customer information (for walk-ins without accounts)
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            
            // Queue information
            $table->integer('position')->default(0); 
            $table->enum('type', ['walk_in', 'appointment'])->default('walk_in');
            $table->enum('status', [
                'waiting',      
                'notified',     // Called by barber
                'confirmed',    
                'in_progress',  
                'completed',    
                'cancelled',    
                'no_show'       
            ])->default('waiting');
            
            $table->timestamp('scheduled_time')->nullable(); // For appointments
            $table->timestamp('estimated_start_time')->nullable();
            $table->timestamp('estimated_end_time')->nullable();
            $table->timestamp('actual_start_time')->nullable();
            $table->timestamp('actual_end_time')->nullable();
            $table->timestamp('called_at')->nullable(); 
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            // Service information
            $table->text('customer_notes')->nullable();
            $table->text('barber_notes')->nullable();
            
            // Cancellation tracking
            $table->enum('cancelled_by', [
                'customer', 
                'barber', 
                'admin', 
                'super admin', 
                'user', 
                'system'
            ])->nullable();
            $table->text('cancellation_reason')->nullable();
            
            // Notification tracking
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->enum('reminder_status', ['pending', 'sent', 'failed'])->default('pending');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};

