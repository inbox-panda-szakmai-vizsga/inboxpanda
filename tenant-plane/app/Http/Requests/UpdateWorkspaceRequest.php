<?php

namespace App\Http\Requests;

use App\Models\Workspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateWorkspaceRequest extends TenantFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->isAdmin() && $this->targetWorkspaceId() === $this->currentWorkspaceId();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subdomain' => ['sometimes', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('workspaces', 'subdomain')->ignore($this->targetWorkspaceId())],
            'settings' => ['sometimes', 'array'],
        ];
    }

    /**
     * The id of the workspace being updated (route model binding or raw id).
     */
    protected function targetWorkspaceId(): ?int
    {
        $workspace = $this->route('workspace');

        return $workspace instanceof Workspace ? $workspace->id : (is_numeric($workspace) ? (int) $workspace : null);
    }
}
