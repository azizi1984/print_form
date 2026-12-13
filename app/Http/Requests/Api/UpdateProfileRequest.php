<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->has('profile_id') && is_string($this->input('profile_id'))) {
            $normalized['profile_id'] = strtoupper(trim($this->input('profile_id')));
        }

        if ($this->has('profile_tax') && is_string($this->input('profile_tax'))) {
            $normalized['profile_tax'] = trim($this->input('profile_tax'));
        }

        if ($this->has('profile_remark') && is_string($this->input('profile_remark'))) {
            $normalized['profile_remark'] = trim($this->input('profile_remark'));
        }

        if (! empty($normalized)) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'profile_id' => ['required', 'string', 'max:5'],
            'profile_tax' => ['sometimes', 'required', 'string', 'regex:/^\d{13}$/'],
            'profile_remark' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ];
    }
}
