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
        Schema::create('buses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')
                ->constrained('bus_owners')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('bus_number', 50);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('bus_number', 'uq_buses_bus_number');
            $table->index(['owner_id', 'is_active'], 'idx_buses_owner_active');
            $table->index('is_active', 'idx_buses_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buses');
    }
};
