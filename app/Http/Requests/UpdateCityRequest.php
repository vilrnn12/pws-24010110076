<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $city = $this->route('city');
        $required = $this->isMethod('put')
            ? ['required']
            : ['sometimes', 'required'];

        return [
            'province_id' => [
                ...$required,
                'integer',
                Rule::exists('provinces', 'id')->whereNull('deleted_at'),
            ],
            'code' => [
                ...$required,
                'string',
                'max:10',
                Rule::unique('cities', 'code')->ignore($city),
            ],
            'name' => [...$required, 'string', 'max:100'],
        ];
    }
}
