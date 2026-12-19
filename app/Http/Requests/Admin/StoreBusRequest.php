<?php

namespace App\Http\Requests\Admin;

class StoreBusRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'owner_id' => ['required', 'integer', 'exists:bus_owners,id'],
            'bus_number' => ['required', 'string', 'max:50', 'unique:buses,bus_number'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
