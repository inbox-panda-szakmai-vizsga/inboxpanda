<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateWorkspaceRequest;
use App\Models\Workspace;

class WorkspaceController extends Controller
{

    // GET one, GET all, POST (internal), DELETE (internal), PATCH

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Workspace $workspace)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateWorkspaceRequest $request, Workspace $workspace)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Workspace $workspace)
    {
        //
    }
}
