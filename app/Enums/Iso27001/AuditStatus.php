<?php

namespace App\Enums\Iso27001;

enum AuditStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Reported = 'reported';
    case Closed = 'closed';
}
