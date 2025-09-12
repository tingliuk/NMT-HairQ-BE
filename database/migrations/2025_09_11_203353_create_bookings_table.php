<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('barber_id')->nullable()->constrained('barbers')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();

            // Customer info (for guest users without accounts)
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();

            // Appointment details
            $table->timestamp('scheduled_start_time')->nullable(); // chosen appointment start
            $table->timestamp('scheduled_end_time')->nullable();   // chosen appointment end
            $table->timestamp('actual_start_time')->nullable();
            $table->timestamp('actual_end_time')->nullable();

            $table->enum('status', [
                'pending',     // newly created, not yet confirmed
                'confirmed',   // confirmed & locked
                'in_progress', // customer being served
                'completed',   // done
                'cancelled',   // cancelled by either side
                'no_show',      // customer didn’t show up
            ])->default('pending');

            $table->text('customer_notes')->nullable();
            $table->text('barber_notes')->nullable();

            // Cancellation tracking
            $table->enum('cancelled_by', [
                'customer',
                'barber',
                'admin',
                'system',
            ])->nullable();
            $table->text('cancellation_reason')->nullable();

            // Notifications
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
        Schema::dropIfExists('bookings');
    }
};
