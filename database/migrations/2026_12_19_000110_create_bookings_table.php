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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_reference', 32);
            $table->enum('booking_type', ['direct_office', 'agent', 'other_office']);
            $table->date('travel_date');
            $table->foreignId('bus_id')
                ->constrained('buses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('route_id')
                ->constrained('routes')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('owner_id')
                ->nullable()
                ->constrained('bus_owners')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('travel_agent_id')
                ->nullable()
                ->constrained('travel_agents')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('other_office_id')
                ->nullable()
                ->constrained('other_offices')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('customer_name', 120);
            $table->string('customer_mobile', 20);
            $table->unsignedSmallInteger('number_of_seats');
            $table->string('seat_numbers_summary', 255);
            $table->decimal('fare_per_seat', 10, 2);
            $table->decimal('total_fare', 12, 2);
            $table->string('bus_number_snapshot', 50);
            $table->string('owner_name_snapshot', 120)->nullable();
            $table->string('route_name_snapshot', 150);
            $table->string('agent_name_snapshot', 120)->nullable();
            $table->string('other_office_name_snapshot', 150)->nullable();
            $table->decimal('ldr_commission_rate', 5, 2);
            $table->decimal('ldr_commission_amount', 12, 2);
            $table->decimal('agent_commission_rate', 5, 2)->default('0.00');
            $table->decimal('agent_commission_amount', 12, 2)->default('0.00');
            $table->decimal('other_office_share_rate', 5, 2)->default('0.00');
            $table->decimal('other_office_share_amount', 12, 2)->default('0.00');
            $table->decimal('owner_payable_before_supplies', 12, 2)->default('0.00');
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->unique('booking_reference', 'uq_bookings_reference');
            $table->unique(['id', 'bus_id', 'travel_date', 'route_id'], 'uq_bookings_identity_scope');
            $table->index(['bus_id', 'travel_date', 'route_id'], 'idx_bookings_bus_date');
            $table->index(['owner_id', 'travel_date', 'bus_id'], 'idx_bookings_owner_date');
            $table->index(['other_office_id', 'travel_date'], 'idx_bookings_other_office_date');
            $table->index(['booking_type', 'travel_date'], 'idx_bookings_type_date');
            $table->index(['travel_agent_id', 'travel_date'], 'idx_bookings_agent_date');
            $table->index(['travel_date', 'route_id'], 'idx_bookings_date_route');
            $table->index(['customer_mobile', 'travel_date'], 'idx_bookings_customer_mobile');
            $table->index('customer_name', 'idx_bookings_customer_name');
            $table->index('created_at', 'idx_bookings_created_at');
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
