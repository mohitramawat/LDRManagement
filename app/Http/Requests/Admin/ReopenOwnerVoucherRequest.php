<?php

namespace App\Http\Requests\Admin;

class ReopenOwnerVoucherRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'reopen_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
