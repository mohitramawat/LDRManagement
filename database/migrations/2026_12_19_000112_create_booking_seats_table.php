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
        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('bus_id');
            $table->date('travel_date');
            $table->unsignedBigInteger('route_id');
            $table->string('seat_number', 20);
            $table->timestamps();

            $table->index(['booking_id', 'bus_id', 'travel_date', 'route_id'], 'idx_booking_seats_parent_scope');
            $table->unique(['bus_id', 'travel_date', 'route_id', 'seat_number'], 'uq_booking_seats_slot');

            $table->foreign(['booking_id', 'bus_id', 'travel_date', 'route_id'], 'fk_booking_seats_parent_scope')
                ->references(['id', 'bus_id', 'travel_date', 'route_id'])
                ->on('bookings')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_seats');
    }
};
