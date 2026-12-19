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
        Schema::create('owner_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number', 32);
            $table->foreignId('bus_id')
                ->constrained('buses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('owner_id')
                ->constrained('bus_owners')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->enum('period_type', ['last_7_days', 'last_10_days', 'one_month', 'custom']);
            $table->date('period_start_date');
            $table->date('period_end_date');
            $table->enum('workflow_status', ['draft', 'finalized', 'reopened'])->default('draft');
            $table->enum('settlement_status', ['not_settled', 'settled'])->default('not_settled');
            $table->string('bus_number_snapshot', 50);
            $table->string('owner_name_snapshot', 120);
            $table->text('routes_summary_snapshot')->nullable();
            $table->unsignedInteger('total_trips_count')->default(0);
            $table->unsignedInteger('total_seats_count')->default(0);
            $table->decimal('gross_fare_total', 12, 2)->default('0.00');
            $table->decimal('ldr_commission_total', 12, 2)->default('0.00');
            $table->decimal('agent_commission_total', 12, 2)->default('0.00');
            $table->decimal('net_owner_payable', 12, 2)->default('0.00');
            $table->unsignedInteger('bedsheet_qty')->default(0);
            $table->decimal('bedsheet_deduction_total', 12, 2)->default('0.00');
            $table->unsignedInteger('water_bottle_qty')->default(0);
            $table->decimal('water_bottle_deduction_total', 12, 2)->default('0.00');
            $table->decimal('final_owner_payable', 12, 2)->default('0.00');
            $table->decimal('direct_owner_receipts_total', 12, 2)->default('0.00');
            $table->decimal('earlier_owner_payments_total', 12, 2)->default('0.00');
            $table->decimal('remaining_payable', 12, 2)->default('0.00');
            $table->boolean('is_negative_payable_flagged')->default(false);
            $table->date('issue_date');
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('reopened_at')->nullable();
            $table->foreignId('reopened_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('reopen_reason', 255)->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('voucher_number', 'uq_owner_vouchers_number');
            $table->unique(['bus_id', 'period_start_date', 'period_end_date'], 'uq_owner_vouchers_bus_period');
            $table->index(['owner_id', 'period_start_date', 'period_end_date'], 'idx_ov_owner_period');
            $table->index(['workflow_status', 'settlement_status', 'issue_date'], 'idx_ov_status_issue');
            $table->index('settlement_status', 'idx_ov_settlement_status');
            $table->index('is_negative_payable_flagged', 'idx_ov_negative_flagged');
            $table->index('issue_date', 'idx_ov_issue_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('owner_vouchers');
    }
};
