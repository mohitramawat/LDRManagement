<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateBusRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $bus = $this->route('bus');
        $busId = is_object($bus) ? $bus->getKey() : $bus;

        return [
            'owner_id' => ['sometimes', 'required', 'integer', 'exists:bus_owners,id'],
            'current_route_id' => ['sometimes', 'nullable', 'integer', 'exists:routes,id'],
            'online_office_commission_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:85'],
            'bus_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('buses', 'bus_number')->ignore($busId)],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
