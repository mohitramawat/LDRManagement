<?php

namespace App\Models;

use App\Enums\BookingPaymentMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeExpense extends Model
{
    protected $table = 'office_expenses';

    protected $fillable = [
        'expense_date',
        'category_id',
        'category_name_snapshot',
        'description',
        'amount',
        'payment_mode',
        'paid_to',
        'receipt_path',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'payment_mode' => BookingPaymentMode::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(OfficeExpenseCategory::class, 'category_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
