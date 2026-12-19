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
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('route_name', 150);
            $table->string('origin_city', 80);
            $table->string('destination_city', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('route_name', 'uq_routes_route_name');
            $table->unique(['origin_city', 'destination_city'], 'uq_routes_origin_dest');
            $table->index(['is_active', 'route_name'], 'idx_routes_active_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};
