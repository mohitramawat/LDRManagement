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
        Schema::create('owner_voucher_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_voucher_id')
                ->constrained('owner_vouchers')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('booking_reference_snapshot', 32);
            $table->date('travel_date_snapshot');
            $table->unsignedBigInteger('route_id_snapshot');
            $table->unsignedSmallInteger('number_of_seats_snapshot');
            $table->decimal('gross_fare_snapshot', 12, 2);
            $table->decimal('ldr_commission_snapshot', 12, 2);
            $table->decimal('agent_commission_snapshot', 12, 2);
            $table->decimal('net_owner_payable_snapshot', 12, 2);
            $table->timestamps();

            $table->unique(['owner_voucher_id', 'booking_id'], 'uq_ovb_voucher_booking');
            $table->index(['booking_id', 'owner_voucher_id'], 'idx_ovb_booking');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('owner_voucher_bookings');
    }
};
