<?php

namespace App\Enums\Iso22000;

enum AuditStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Reported = 'reported';
    case Closed = 'closed';
}
