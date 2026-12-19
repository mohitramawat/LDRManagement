<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingPaymentMode;
use Illuminate\Validation\Rule;

class UpdateOfficeExpenseRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'expense_date' => ['sometimes', 'date'],
            'category_id' => ['sometimes', 'integer', 'exists:office_expense_categories,id'],
            'description' => ['sometimes', 'string', 'max:255'],
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'payment_mode' => ['sometimes', Rule::enum(BookingPaymentMode::class)],
            'paid_to' => ['nullable', 'string', 'max:120'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
