<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StaffAuthController extends Controller
{
    /**
     * Log in a staff member.
     */
    public function store(LoginRequest $request): UserResource
    {
        if (! Auth::attempt([...$request->validated(), 'workspace_id' => $request->currentWorkspaceId()])) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();

        return new UserResource(auth()->user());
    }

    /**
     * Display the authenticated staff member.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource(auth()->user());
    }

    /**
     * Log out the authenticated staff member.
     */
    public function destroy(Request $request): Response
    {
        Auth::guard('staff')->logout();

        $request->session()->regenerate(true);

        return response()->noContent();
    }

    /**
     * Send a password reset link.
     */
    public function forgotPassword(Request $request)
    {
        //
    }

    /**
     * Reset the password with a reset token.
     */
    public function resetPassword(Request $request)
    {
        //
    }
}
