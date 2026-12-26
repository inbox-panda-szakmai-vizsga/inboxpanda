<?php

namespace App\Http\Requests;

use App\Models\TicketCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateTicketCategoryRequest extends TenantFormRequest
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
                'sometimes',
                'string',
                'max:50',
                'alpha_dash:ascii',
                Rule::unique('ticket_categories', 'slug')->where('workspace_id', $this->currentWorkspaceId())
                    ->ignore($this->route('ticket_category') instanceof TicketCategory ? $this->route('ticket_category')->id : $this->route('ticket_category')),
            ],
            'pretty_name' => ['sometimes', 'string', 'max:255'],
            'color_hex' => ['sometimes', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'required_roles_any' => ['sometimes', 'nullable', 'array'],
            'required_roles_any.*' => ['required', 'string', 'max:50', 'distinct'],
            'required_roles_all' => ['sometimes', 'nullable', 'array'],
            'required_roles_all.*' => ['required', 'string', 'max:50', 'distinct'],
        ];
    }
}
