<?php

namespace App\Enums\Iso27001;

enum DocumentApprovalDecision: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
