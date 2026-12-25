<?php

namespace App\Enums\Iso22000;

enum DocumentApprovalDecision: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
