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
        Schema::create('other_office_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_reference', 32);
            $table->foreignId('other_office_id')
                ->constrained('other_offices')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'card', 'other']);
            $table->enum('upi_provider', ['gpay', 'phonepe', 'paytm', 'other'])->nullable();
            $table->string('transaction_reference', 100)->nullable();
            $table->string('other_office_name_snapshot', 150);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->unique('payment_reference', 'uq_other_office_payments_ref');
            $table->index(['other_office_id', 'payment_date'], 'idx_oop_office_date');
            $table->index('payment_date', 'idx_oop_payment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('other_office_payments');
    }
};
