<?php

namespace App\Enums;

enum ConcertStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';
}
