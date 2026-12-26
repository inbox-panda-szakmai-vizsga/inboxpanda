<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class UpdateAttachmentTicketMessageRequest extends TenantFormRequest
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
            'ticket_message_id' => [
                'sometimes',
                'integer',
                Rule::exists('ticket_messages', 'id')->where(fn (Builder $query) => $query->whereIn(
                    'ticket_id',
                    fn (Builder $parents) => $parents->select('id')->from('tickets')->where('workspace_id', $this->currentWorkspaceId()),
                )),
            ],
            'attachment_id' => ['sometimes', 'integer', Rule::exists('attachments', 'id')->where('workspace_id', $this->currentWorkspaceId())],
        ];
    }
}
