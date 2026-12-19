<?php

namespace App\Http\Requests\Admin;

class StoreOtherOfficeRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'office_name' => ['required', 'string', 'max:150', 'unique:other_offices,office_name'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
