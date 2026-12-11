<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDistrictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $district = $this->route('district');
        $required = $this->isMethod('put')
            ? ['required']
            : ['sometimes', 'required'];

        return [
            'city_id' => [
                ...$required,
                'integer',
                Rule::exists('cities', 'id')->whereNull('deleted_at'),
            ],
            'code' => [
                ...$required,
                'string',
                'max:10',
                Rule::unique('districts', 'code')->ignore($district),
            ],
            'name' => [...$required, 'string', 'max:100'],
        ];
    }
}
