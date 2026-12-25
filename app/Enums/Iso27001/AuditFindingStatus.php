<?php

namespace App\Enums\Iso27001;

enum AuditFindingStatus: string
{
    case Open = 'open';
    case FollowUp = 'follow_up';
    case Closed = 'closed';
}
