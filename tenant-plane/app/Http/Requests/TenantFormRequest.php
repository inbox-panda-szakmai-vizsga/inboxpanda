<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base request for endpoints served on a `{tenant}.inboxpanda.site` domain
 * behind the {@see ResolveWorkspace} middleware.
 * Use {@see currentWorkspaceId()} to scope `exists` / `unique` rules so input
 * can never reference another workspace's records.
 */
abstract class TenantFormRequest extends FormRequest
{
    /**
     * The workspace addressed by the `{tenant}` subdomain, as resolved by the
     * {@see ResolveWorkspace} middleware.
     */
    public function currentWorkspaceId(): int
    {
        return app(Workspace::class)->id;
    }

    protected function prepareForValidation(): void
    {
        if (\is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower($this->input('email'))]);
        }
    }

    /**
     * Whether the request comes from an authenticated staff member.
     */
    protected function isStaff(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * Whether the request comes from a workspace administrator.
     */
    protected function isAdmin(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('admin');
    }
}
