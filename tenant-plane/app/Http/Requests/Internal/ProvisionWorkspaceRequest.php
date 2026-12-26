<?php

namespace App\Http\Requests\Internal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProvisionWorkspaceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** Only reachable behind the InternalAPIAuth middleware (control-plane). */
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (\is_string($this->input('owner_email'))) {
            $this->merge(['owner_email' => mb_strtolower($this->input('owner_email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:50'],
            'subdomain' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'], // Rule::unique('workspaces', 'subdomain')],
            'subscription_id' => ['required', 'integer', 'min:1'], // Rule::unique('workspaces', 'subscription_id')],
            'settings' => ['sometimes', 'array'],
            'owner_email' => ['email', 'required'],
        ];
    }
}
