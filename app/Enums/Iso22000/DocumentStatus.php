<?php

namespace App\Enums\Iso22000;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Obsolete = 'obsolete';
}
