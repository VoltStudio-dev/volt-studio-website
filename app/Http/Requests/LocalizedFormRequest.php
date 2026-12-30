<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class LocalizedFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return trans('validation.attributes');
    }

    /** @return array<string, mixed> */
    public function messages(): array
    {
        return trans('validation.custom');
    }
}
