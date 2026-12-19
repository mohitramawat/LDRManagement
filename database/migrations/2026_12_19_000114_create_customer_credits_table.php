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
        Schema::create('customer_credits', function (Blueprint $table) {
            $table->id();
            $table->string('credit_reference', 32);
            $table->foreignId('source_booking_id')
                ->nullable()
                ->constrained('bookings')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('source_booking_reference_snapshot', 32);
            $table->string('customer_name', 120);
            $table->string('customer_mobile', 20);
            $table->date('credit_date');
            $table->decimal('credit_amount', 12, 2);
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'card', 'other']);
            $table->enum('upi_provider', ['gpay', 'phonepe', 'paytm', 'other'])->nullable();
            $table->enum('collection_channel', ['office_agency', 'direct_owner_driver']);
            $table->string('transaction_reference', 100)->nullable();
            $table->enum('status', ['unallocated', 'resolved'])->default('unallocated');
            $table->foreignId('admin_confirmed_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('admin_confirmed_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('credit_reference', 'uq_customer_credits_ref');
            $table->index(['customer_mobile', 'status'], 'idx_credits_mobile_status');
            $table->index('source_booking_id', 'idx_credits_source_booking');
            $table->index('source_booking_reference_snapshot', 'idx_credits_source_ref');
            $table->index('customer_name', 'idx_credits_customer_name');
            $table->index('credit_date', 'idx_credits_date');
            $table->index('status', 'idx_credits_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_credits');
    }
};
