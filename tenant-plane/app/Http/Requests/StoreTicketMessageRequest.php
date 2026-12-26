<?php

namespace App\Http\Requests;

use App\Enums\MessageType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreTicketMessageRequest extends TenantFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** Staff and OTP-verified customers; ticket ownership is checked by the controller/policy. */
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:10000'],
            'message_type' => [Rule::prohibitedIf(! $this->isStaff()), 'sometimes', Rule::enum(MessageType::class)],
            'reply_to' => ['sometimes', 'nullable', 'integer', Rule::exists('ticket_messages', 'id')],
            'attachment_ids' => ['sometimes', 'array', 'max:10'],
            'attachment_ids.*' => ['integer', 'distinct', Rule::exists('attachments', 'id')->where('workspace_id', $this->currentWorkspaceId())],
        ];
    }
}
