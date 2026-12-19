<?php

namespace App\Http\Requests\Admin;

class ToggleOtherOfficeSettledRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'is_settled' => ['required', 'boolean'],
        ];
    }
}
