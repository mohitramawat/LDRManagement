<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routes', function (Blueprint $table): void {
            $table->boolean('is_master_route')->default(true)->after('is_active');
            $table->index(['is_master_route', 'is_active', 'route_name'], 'idx_routes_master_active_name');
        });

        // Hide previously auto-created ticket-pair routes (en-dash format with no bus assigned)
        // from the Admin Running Routes master list while preserving FK integrity for bookings.
        $assignedRouteIds = DB::table('buses')
            ->whereNotNull('current_route_id')
            ->pluck('current_route_id')
            ->all();

        DB::table('routes')
            ->where('route_name', 'like', '% – %')
            ->when($assignedRouteIds !== [], fn ($q) => $q->whereNotIn('id', $assignedRouteIds))
            ->update(['is_master_route' => false]);
    }

    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table): void {
            $table->dropIndex('idx_routes_master_active_name');
            $table->dropColumn('is_master_route');
        });
    }
};
