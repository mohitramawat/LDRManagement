<?php

namespace App\Http\Requests\Admin;

class StoreBusRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'owner_id' => ['required', 'integer', 'exists:bus_owners,id'],
            'current_route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'online_office_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:85'],
            'bus_number' => ['required', 'string', 'max:50', 'unique:buses,bus_number'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
