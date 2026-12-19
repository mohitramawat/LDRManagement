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
        Schema::create('daily_bus_supplies', function (Blueprint $table) {
            $table->id();
            $table->date('issue_date');
            $table->foreignId('bus_id')
                ->constrained('buses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('owner_id')
                ->constrained('bus_owners')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('supply_item_id')
                ->constrained('supply_items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('bus_number_snapshot', 50);
            $table->string('owner_name_snapshot', 120);
            $table->string('supply_item_name_snapshot', 100);
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->decimal('applied_rate', 10, 2);
            $table->decimal('total_amount', 12, 2);
            $table->text('notes')->nullable();
            $table->foreignId('issued_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->unique(['bus_id', 'issue_date', 'supply_item_id'], 'uq_daily_bus_supplies_slot');
            $table->index(['issue_date', 'bus_id'], 'idx_supplies_date_bus');
            $table->index(['owner_id', 'issue_date'], 'idx_supplies_owner_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_bus_supplies');
    }
};
