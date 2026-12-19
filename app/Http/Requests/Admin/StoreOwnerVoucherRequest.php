<?php

namespace App\Http\Requests\Admin;

use App\Enums\OwnerVoucherPeriod;
use Illuminate\Validation\Rule;

class StoreOwnerVoucherRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'period_type' => ['required', Rule::enum(OwnerVoucherPeriod::class)],
            'period_start_date' => ['required_if:period_type,custom', 'nullable', 'date'],
            'period_end_date' => ['required_if:period_type,custom', 'nullable', 'date', 'after_or_equal:period_start_date'],
            'anchor_date' => ['nullable', 'date'],
            'issue_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
