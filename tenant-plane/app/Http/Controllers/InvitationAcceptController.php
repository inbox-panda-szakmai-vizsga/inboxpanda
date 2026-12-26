<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InvitationAcceptController extends Controller
{
    /**
     * Display the invitation belonging to the token.
     */
    public function show(string $token)
    {
        //
    }

    /**
     * Accept the invitation and create the staff member.
     */
    public function store(Request $request, string $token)
    {
        //
    }
}
