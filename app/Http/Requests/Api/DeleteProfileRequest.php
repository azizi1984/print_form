<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class DeleteProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('profile_id') && is_string($this->input('profile_id'))) {
            $this->merge([
                'profile_id' => strtoupper(trim($this->input('profile_id'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'profile_id' => ['required', 'string', 'max:5'],
        ];
    }
}
