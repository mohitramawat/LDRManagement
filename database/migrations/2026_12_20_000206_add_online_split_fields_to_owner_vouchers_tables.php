<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owner_vouchers', function (Blueprint $table): void {
            $table->decimal('platform_commission_total', 12, 2)
                ->default('0.00')
                ->after('agent_commission_total');
            $table->decimal('offline_owner_payable_total', 12, 2)
                ->default('0.00')
                ->after('net_owner_payable');
            $table->decimal('online_owner_payable_total', 12, 2)
                ->default('0.00')
                ->after('offline_owner_payable_total');
            $table->unsignedInteger('offline_seats_count')
                ->default(0)
                ->after('total_seats_count');
            $table->unsignedInteger('online_seats_count')
                ->default(0)
                ->after('offline_seats_count');
        });

        Schema::table('owner_voucher_bookings', function (Blueprint $table): void {
            $table->string('booking_type_snapshot', 30)
                ->default('direct_office')
                ->after('booking_reference_snapshot');
            $table->string('online_platform_name_snapshot', 60)
                ->nullable()
                ->after('booking_type_snapshot');
            $table->string('route_name_snapshot', 150)
                ->nullable()
                ->after('route_id_snapshot');
            $table->decimal('platform_commission_snapshot', 12, 2)
                ->default('0.00')
                ->after('agent_commission_snapshot');
        });

        // Backfill existing vouchers safely so historical vouchers show Offline Payable & Route names cleanly
        DB::table('owner_vouchers')->update([
            'offline_owner_payable_total' => DB::raw('net_owner_payable'),
            'offline_seats_count' => DB::raw('total_seats_count'),
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                UPDATE owner_voucher_bookings ovb
                INNER JOIN bookings b ON b.id = ovb.booking_id
                SET ovb.booking_type_snapshot = b.booking_type,
                    ovb.online_platform_name_snapshot = b.online_platform_name,
                    ovb.route_name_snapshot = b.route_name_snapshot,
                    ovb.platform_commission_snapshot = b.platform_commission_amount
            ');
        }
    }

    public function down(): void
    {
        Schema::table('owner_voucher_bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'booking_type_snapshot',
                'online_platform_name_snapshot',
                'route_name_snapshot',
                'platform_commission_snapshot',
            ]);
        });

        Schema::table('owner_vouchers', function (Blueprint $table): void {
            $table->dropColumn([
                'platform_commission_total',
                'offline_owner_payable_total',
                'online_owner_payable_total',
                'offline_seats_count',
                'online_seats_count',
            ]);
        });
    }
};
