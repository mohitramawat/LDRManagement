<?php

namespace App\Http\Requests\Admin;

use App\Enums\SupplyItemCode;
use Illuminate\Validation\Rule;

class StoreDailyBusSupplyRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'issue_date' => ['required', 'date'],
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'supply_item_id' => ['required_without:supply_item_code', 'nullable', 'integer', 'exists:supply_items,id'],
            'supply_item_code' => ['required_without:supply_item_id', 'nullable', Rule::enum(SupplyItemCode::class)],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:1'],
            'applied_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
