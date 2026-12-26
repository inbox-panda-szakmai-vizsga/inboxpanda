<?php

namespace App\Http\Requests;

use App\Enums\ChatStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateChatRequest extends TenantFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** The customer may add an e-mail address; only staff may change the status. */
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
            'email' => ['sometimes', 'email', 'max:255'],
            'status' => [Rule::prohibitedIf(! $this->isStaff()), 'sometimes', Rule::enum(ChatStatus::class)],
        ];
    }
}
