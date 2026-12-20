<?php

namespace App\Http\Requests\Admin;

class DeleteOwnerVoucherRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Enter your Admin password to delete this finalized voucher.',
            'password.current_password' => 'Incorrect Admin password. Voucher was not deleted.',
        ];
    }
}
