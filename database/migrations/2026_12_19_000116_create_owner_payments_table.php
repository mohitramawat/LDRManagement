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
        Schema::create('owner_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_reference', 32);
            $table->foreignId('owner_id')
                ->constrained('bus_owners')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('bus_id')
                ->constrained('buses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('owner_voucher_id')
                ->nullable()
                ->constrained('owner_vouchers')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'card', 'other']);
            $table->enum('upi_provider', ['gpay', 'phonepe', 'paytm', 'other'])->nullable();
            $table->string('transaction_reference', 100)->nullable();
            $table->string('bus_number_snapshot', 50);
            $table->string('owner_name_snapshot', 120);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->unique('payment_reference', 'uq_owner_payments_ref');
            $table->index(['owner_id', 'bus_id', 'payment_date'], 'idx_op_owner_bus_date');
            $table->index(['owner_voucher_id', 'payment_date'], 'idx_op_voucher');
            $table->index('bus_id', 'idx_op_bus_id');
            $table->index('payment_date', 'idx_op_payment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('owner_payments');
    }
};
