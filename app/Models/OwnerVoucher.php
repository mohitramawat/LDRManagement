<?php

namespace App\Models;

use App\Enums\OwnerVoucherPeriod;
use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnerVoucher extends Model
{
    protected $table = 'owner_vouchers';

    protected $fillable = [
        'voucher_number',
        'bus_id',
        'owner_id',
        'period_type',
        'period_start_date',
        'period_end_date',
        'workflow_status',
        'settlement_status',
        'bus_number_snapshot',
        'owner_name_snapshot',
        'routes_summary_snapshot',
        'total_trips_count',
        'total_seats_count',
        'offline_seats_count',
        'online_seats_count',
        'gross_fare_total',
        'ldr_commission_total',
        'agent_commission_total',
        'platform_commission_total',
        'net_owner_payable',
        'offline_owner_payable_total',
        'online_owner_payable_total',
        'bedsheet_qty',
        'bedsheet_deduction_total',
        'water_bottle_qty',
        'water_bottle_deduction_total',
        'final_owner_payable',
        'direct_owner_receipts_total',
        'earlier_owner_payments_total',
        'remaining_payable',
        'is_negative_payable_flagged',
        'issue_date',
        'finalized_at',
        'finalized_by',
        'reopened_at',
        'reopened_by',
        'reopen_reason',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_type' => OwnerVoucherPeriod::class,
            'period_start_date' => 'date',
            'period_end_date' => 'date',
            'workflow_status' => OwnerVoucherStatus::class,
            'settlement_status' => OwnerVoucherSettlementStatus::class,
            'total_trips_count' => 'integer',
            'total_seats_count' => 'integer',
            'offline_seats_count' => 'integer',
            'online_seats_count' => 'integer',
            'gross_fare_total' => 'decimal:2',
            'ldr_commission_total' => 'decimal:2',
            'agent_commission_total' => 'decimal:2',
            'platform_commission_total' => 'decimal:2',
            'net_owner_payable' => 'decimal:2',
            'offline_owner_payable_total' => 'decimal:2',
            'online_owner_payable_total' => 'decimal:2',
            'bedsheet_qty' => 'integer',
            'bedsheet_deduction_total' => 'decimal:2',
            'water_bottle_qty' => 'integer',
            'water_bottle_deduction_total' => 'decimal:2',
            'final_owner_payable' => 'decimal:2',
            'direct_owner_receipts_total' => 'decimal:2',
            'earlier_owner_payments_total' => 'decimal:2',
            'remaining_payable' => 'decimal:2',
            'is_negative_payable_flagged' => 'boolean',
            'issue_date' => 'date',
            'finalized_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class, 'bus_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusOwner::class, 'owner_id');
    }

    public function voucherBookings(): HasMany
    {
        return $this->hasMany(OwnerVoucherBooking::class, 'owner_voucher_id');
    }

    public function ownerVoucherBookings(): HasMany
    {
        return $this->voucherBookings();
    }

    public function ownerPayments(): HasMany
    {
        return $this->hasMany(OwnerPayment::class, 'owner_voucher_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
