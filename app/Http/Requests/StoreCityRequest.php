<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'province_id' => [
                'required',
                'integer',
                Rule::exists('provinces', 'id')->whereNull('deleted_at'),
            ],
            'code' => ['required', 'string', 'max:10', 'unique:cities,code'],
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}
