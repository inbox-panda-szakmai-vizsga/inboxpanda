<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends TenantFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->isStaff();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('customers', 'email')
                    ->where('workspace_id', $this->currentWorkspaceId())
                    ->ignore($this->route('customer') instanceof Customer ? $this->route('customer')->id : $this->route('customer')),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
