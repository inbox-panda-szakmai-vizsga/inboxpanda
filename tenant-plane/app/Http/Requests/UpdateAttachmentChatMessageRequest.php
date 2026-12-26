<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class UpdateAttachmentChatMessageRequest extends TenantFormRequest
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
            'chat_message_id' => [
                'sometimes',
                'integer',
                Rule::exists('chat_messages', 'id')->where(fn (Builder $query) => $query->whereIn(
                    'chat_id',
                    fn (Builder $parents) => $parents->select('id')->from('chats')->where('workspace_id', $this->currentWorkspaceId()),
                )),
            ],
            'attachment_id' => ['sometimes', 'integer', Rule::exists('attachments', 'id')->where('workspace_id', $this->currentWorkspaceId())],
        ];
    }
}
