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
        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_reference', 32);
            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->enum('entry_type', ['payment', 'reversal', 'replacement'])->default('payment');
            $table->unsignedBigInteger('reversed_payment_id')->nullable();
            $table->unsignedBigInteger('replacement_for_reversal_id')->nullable();
            $table->unsignedBigInteger('root_payment_id')->nullable();
            $table->string('original_payment_reference_snapshot', 32)->nullable();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'card', 'other']);
            $table->enum('upi_provider', ['gpay', 'phonepe', 'paytm', 'other'])->nullable();
            $table->enum('collection_channel', ['office_agency', 'direct_owner_driver']);
            $table->string('transaction_reference', 100)->nullable();
            $table->string('correction_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->unique('payment_reference', 'uq_booking_payments_ref');
            $table->unique('reversed_payment_id', 'uq_bp_reversed_payment');
            $table->unique('replacement_for_reversal_id', 'uq_bp_replacement_for_reversal');
            $table->index(['booking_id', 'payment_date'], 'idx_bp_booking_date');
            $table->index(['collection_channel', 'payment_date'], 'idx_bp_channel_date');
            $table->index(['root_payment_id', 'created_at'], 'idx_bp_root_payment');
            $table->index('entry_type', 'idx_bp_entry_type');
            $table->index('payment_date', 'idx_bp_payment_date');
            $table->index('payment_mode', 'idx_bp_payment_mode');
        });

        Schema::table('booking_payments', function (Blueprint $table) {
            $table->foreign('reversed_payment_id', 'fk_bp_reversed_payment')
                ->references('id')
                ->on('booking_payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign('replacement_for_reversal_id', 'fk_bp_replacement_for_reversal')
                ->references('id')
                ->on('booking_payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign('root_payment_id', 'fk_bp_root_payment')
                ->references('id')
                ->on('booking_payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE booking_payments ADD CONSTRAINT chk_bp_amount_nonzero CHECK (amount <> 0.00)');
            DB::statement("
                ALTER TABLE booking_payments ADD CONSTRAINT chk_bp_entry_semantics CHECK (
                    (
                        entry_type = 'payment'
                        AND amount > 0.00
                        AND reversed_payment_id IS NULL
                        AND replacement_for_reversal_id IS NULL
                        AND root_payment_id IS NULL
                        AND original_payment_reference_snapshot IS NULL
                    )
                    OR
                    (
                        entry_type = 'reversal'
                        AND amount < 0.00
                        AND reversed_payment_id IS NOT NULL
                        AND replacement_for_reversal_id IS NULL
                        AND root_payment_id IS NOT NULL
                        AND original_payment_reference_snapshot IS NOT NULL
                        AND correction_reason IS NOT NULL
                    )
                    OR
                    (
                        entry_type = 'replacement'
                        AND amount > 0.00
                        AND reversed_payment_id IS NULL
                        AND replacement_for_reversal_id IS NOT NULL
                        AND root_payment_id IS NOT NULL
                        AND original_payment_reference_snapshot IS NOT NULL
                        AND correction_reason IS NOT NULL
                    )
                )
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('booking_payments')) {
            Schema::table('booking_payments', function (Blueprint $table) {
                $table->dropForeign('fk_bp_reversed_payment');
                $table->dropForeign('fk_bp_replacement_for_reversal');
                $table->dropForeign('fk_bp_root_payment');
            });

            Schema::dropIfExists('booking_payments');
        }
    }
};
