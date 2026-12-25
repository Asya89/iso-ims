<?php

namespace App\Enums\Iso27001;

enum CapaStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case InProgress = 'in_progress';
    case PendingVerification = 'pending_verification';
    case Closed = 'closed';
}
