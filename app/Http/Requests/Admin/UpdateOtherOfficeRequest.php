<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateOtherOfficeRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $office = $this->route('other_office');
        $officeId = is_object($office) ? $office->getKey() : $office;

        return [
            'office_name' => ['sometimes', 'required', 'string', 'max:150', Rule::unique('other_offices', 'office_name')->ignore($officeId)],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
