<?php

namespace App\Http\Requests\Admin;

use App\Models\City;
use Illuminate\Validation\Validator;

class StoreCityRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $trimmed = trim((string) $this->input('name', ''));
                if ($trimmed === '') {
                    return;
                }

                $exists = City::query()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($trimmed)])
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('name', 'This city already exists in the City Master List.');
                }
            },
        ];
    }
}
