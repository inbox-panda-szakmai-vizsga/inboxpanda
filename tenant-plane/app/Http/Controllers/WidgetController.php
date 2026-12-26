<?php

namespace App\Http\Controllers;

use App\Models\Workspace;

class WidgetController extends Controller
{
    /**
     * Display the public configuration of the embeddable widgets.
     */
    public function show(Workspace $workspace)
    {
        return response()->json(['message' => 'ok']);
    }
}
