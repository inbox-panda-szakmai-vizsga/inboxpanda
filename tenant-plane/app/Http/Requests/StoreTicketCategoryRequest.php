<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreTicketCategoryRequest extends TenantFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slug' => [
                'required',
                'string',
                'max:50',
                'alpha_dash:ascii',
                Rule::unique('ticket_categories', 'slug')->where('workspace_id', $this->currentWorkspaceId()),
            ],
            'pretty_name' => ['required', 'string', 'max:255'],
            'color_hex' => ['sometimes', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'required_roles_any' => ['sometimes', 'nullable', 'array'],
            'required_roles_any.*' => ['required', 'string', 'max:50', 'distinct'],
            'required_roles_all' => ['sometimes', 'nullable', 'array'],
            'required_roles_all.*' => ['required', 'string', 'max:50', 'distinct'],
        ];
    }
}
