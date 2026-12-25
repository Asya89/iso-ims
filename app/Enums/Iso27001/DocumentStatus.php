<?php

namespace App\Enums\Iso27001;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Obsolete = 'obsolete';
}
