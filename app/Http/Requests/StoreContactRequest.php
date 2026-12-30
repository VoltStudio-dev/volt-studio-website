<?php

namespace App\Http\Requests;

class StoreContactRequest extends LocalizedFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+ ()\-\/]{6,40}$/'],
            'company' => ['nullable', 'string', 'max:140'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'locale' => ['required', 'in:bs,en'],
            'website' => ['nullable', 'string', 'max:0'],
            'formed_at' => ['required', 'integer'],
        ];
    }
}
