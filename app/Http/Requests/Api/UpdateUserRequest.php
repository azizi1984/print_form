<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Permission;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:25'],
            'profile_id' => ['required', 'string', 'max:5'],
            'password' => ['nullable', 'string'],
            'comp_tax' => ['nullable', 'string', 'max:15'],
            'firstname' => ['nullable', 'string', 'max:255'],
            'lastname' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'lsp_tax_no' => ['nullable', 'string', 'max:13'],
            'lsp_comp_nmt' => ['nullable', 'string', 'max:255'],
            'lsp' => ['nullable', 'string', 'max:2'],
            'remark' => ['nullable', 'string', 'max:255'],
            'service' => ['nullable', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->has('service') || ! is_array($this->input('service'))) {
                return;
            }

            $requested = collect($this->input('service'))->flatten()->filter()->values();
            if ($requested->isEmpty()) {
                return;
            }

            $allowlist = config('api.allowed_user_permissions', []);
            $disallowed = $requested->diff($allowlist)->values();
            if ($disallowed->isNotEmpty()) {
                $validator->errors()->add(
                    'service',
                    'Unauthorized permissions requested: ' . $disallowed->implode(', ')
                );

                return;
            }

            $existing = Permission::where('guard_name', 'web')
                ->whereIn('name', $requested->all())
                ->pluck('name');

            $missing = $requested->diff($existing)->values();
            if ($missing->isNotEmpty()) {
                $validator->errors()->add(
                    'service',
                    'Invalid permissions requested: ' . $missing->implode(', ')
                );
            }
        });
    }
}
