<?php

namespace App\Http\Requests\Admin;

class UpdateDailyBusSupplyRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:1'],
            'applied_rate' => ['sometimes', 'numeric', 'min:0'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
