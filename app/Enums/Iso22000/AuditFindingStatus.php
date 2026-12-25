<?php

namespace App\Enums\Iso22000;

enum AuditFindingStatus: string
{
    case Open = 'open';
    case FollowUp = 'follow_up';
    case Closed = 'closed';
}
