<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use App\Models\User;
use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the workspace addressed by the `{tenant}` subdomain, binds it into
 * the container as the current {@see Workspace}, and rejects staff members and
 * customers of other workspaces. Must run after authentication on protected routes.
 */
class ResolveWorkspace
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = Workspace::query()
            ->where('subdomain', $request->route('tenant'))
            ->firstOrFail();

        $user = $request->user();

        abort_if(($user instanceof User || $user instanceof Customer) && $user->workspace_id !== $workspace->id, 403);

        app()->instance(Workspace::class, $workspace);

        $request->route()->forgetParameter('tenant');

        return $next($request);
    }
}
