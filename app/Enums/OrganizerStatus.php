<?php

namespace App\Enums;

enum OrganizerStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Disabled = 'disabled';
}
