<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings MODIFY booking_type ENUM('direct_office', 'agent', 'other_office', 'online_platform') NOT NULL");
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('online_platform_name', 60)
                ->nullable()
                ->after('other_office_name_snapshot');
            $table->decimal('platform_commission_rate', 5, 2)
                ->default('0.00')
                ->after('agent_commission_amount');
            $table->decimal('platform_commission_amount', 12, 2)
                ->default('0.00')
                ->after('platform_commission_rate');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'online_platform_name',
                'platform_commission_rate',
                'platform_commission_amount',
            ]);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings MODIFY booking_type ENUM('direct_office', 'agent', 'other_office') NOT NULL");
        }
    }
};
