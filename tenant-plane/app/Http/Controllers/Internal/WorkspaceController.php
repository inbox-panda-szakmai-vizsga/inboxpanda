<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\ProvisionWorkspaceRequest;
use App\Http\Requests\Internal\RetryProvisionEmailRequest;
use App\Http\Requests\Internal\UpdateWorkspaceRequest;
use App\Http\Resources\WorkspaceResource;
use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class WorkspaceController extends Controller
{
    /**
     * Provision the workspace of a newly activated subscription.
     */
    public function provision(ProvisionWorkspaceRequest $request): WorkspaceResource
    {
        $email = $request->validated('owner_email');

        [$workspace, $invite, $token] = \DB::transaction(function () use ($email, $request) {
            $workspace = Workspace::create(['settings' => [], ...$request->safe(['name', 'subdomain', 'subscription_id', 'settings'])]);

            return [$workspace, ...Invitation::generate($email, ['admin', 'owner'], $workspace)];
        });

        $invite->send($token);

        return new WorkspaceResource($workspace);
    }

    public function retry_provision_email(RetryProvisionEmailRequest $request, Workspace $workspace): Response
    {
        $email = $request->validated('email');

        $existingOwner = User::where('email', $email)->where('workspace_id', $workspace->id)->first();
        if ($existingOwner !== null) {
            throw new ConflictHttpException("This workspace's owner has already been invited!");
        }

        [$invite, $token] = Invitation::generate($email, ['admin', 'owner'], $workspace);

        $invite->send($token);

        return response(status: 201);
    }

    /**
     * Display the workspace of the given subscription.
     */
    public function show(Workspace $workspace): WorkspaceResource
    {
        return new WorkspaceResource($workspace);
    }

    /**
     * Sync the subdomain of the workspace.
     */
    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): WorkspaceResource
    {
        $workspace->update($request->validated());

        return new WorkspaceResource($workspace);
    }
}
