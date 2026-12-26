<?php

namespace App\Enums;

/**
 * Visibility of a ticket message; internal notes are staff-only.
 */
enum MessageType: string
{
    case Public = 'public';
    case StaffNote = 'internal_note';
}
