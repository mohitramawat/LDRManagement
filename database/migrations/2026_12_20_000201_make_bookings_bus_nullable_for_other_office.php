<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('booking_seats', function (Blueprint $table) {
                $table->dropForeign('fk_booking_seats_parent_scope');
            });

            Schema::table('bookings', function (Blueprint $table) {
                $table->dropForeign(['bus_id']);
                $table->unsignedBigInteger('bus_id')->nullable()->change();
                $table->string('bus_number_snapshot', 50)->nullable()->change();
                $table->foreign('bus_id')
                    ->references('id')
                    ->on('buses')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });

            Schema::table('booking_seats', function (Blueprint $table) {
                $table->unsignedBigInteger('bus_id')->nullable()->change();

                $table->foreign('booking_id', 'fk_booking_seats_booking')
                    ->references('id')
                    ->on('bookings')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();

                $table->foreign(['booking_id', 'bus_id', 'travel_date', 'route_id'], 'fk_booking_seats_parent_scope')
                    ->references(['id', 'bus_id', 'travel_date', 'route_id'])
                    ->on('bookings')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });

            return;
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('bus_id')->nullable()->change();
            $table->string('bus_number_snapshot', 50)->nullable()->change();
        });

        Schema::table('booking_seats', function (Blueprint $table) {
            $table->unsignedBigInteger('bus_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('booking_seats', function (Blueprint $table) {
                $table->dropForeign('fk_booking_seats_parent_scope');
                $table->dropForeign('fk_booking_seats_booking');
                $table->unsignedBigInteger('bus_id')->nullable(false)->change();
            });

            Schema::table('bookings', function (Blueprint $table) {
                $table->dropForeign(['bus_id']);
                $table->unsignedBigInteger('bus_id')->nullable(false)->change();
                $table->string('bus_number_snapshot', 50)->nullable(false)->change();
                $table->foreign('bus_id')
                    ->references('id')
                    ->on('buses')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });

            Schema::table('booking_seats', function (Blueprint $table) {
                $table->foreign(['booking_id', 'bus_id', 'travel_date', 'route_id'], 'fk_booking_seats_parent_scope')
                    ->references(['id', 'bus_id', 'travel_date', 'route_id'])
                    ->on('bookings')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });

            return;
        }

        Schema::table('booking_seats', function (Blueprint $table) {
            $table->unsignedBigInteger('bus_id')->nullable(false)->change();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('bus_id')->nullable(false)->change();
            $table->string('bus_number_snapshot', 50)->nullable(false)->change();
        });
    }
};
