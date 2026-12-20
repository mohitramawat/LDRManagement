<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buses', function (Blueprint $table): void {
            $table->decimal('online_office_commission_rate', 5, 2)
                ->nullable()
                ->after('current_route_id');
        });

        // Carry over any previously configured owner-level rate to that owner's buses safely
        if (Schema::hasColumn('bus_owners', 'online_office_commission_rate')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('
                    UPDATE buses b
                    INNER JOIN bus_owners o ON o.id = b.owner_id
                    SET b.online_office_commission_rate = o.online_office_commission_rate
                    WHERE o.online_office_commission_rate IS NOT NULL
                ');
            }

            Schema::table('bus_owners', function (Blueprint $table): void {
                $table->dropColumn('online_office_commission_rate');
            });
        }
    }

    public function down(): void
    {
        Schema::table('bus_owners', function (Blueprint $table): void {
            $table->decimal('online_office_commission_rate', 5, 2)
                ->nullable()
                ->after('notes');
        });

        Schema::table('buses', function (Blueprint $table): void {
            $table->dropColumn('online_office_commission_rate');
        });
    }
};
