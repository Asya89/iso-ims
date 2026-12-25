<?php

namespace App\Enums\Iso22000;

enum DocumentApprovalRole: string
{
    case Reviewer = 'reviewer';
    case Approver = 'approver';
}
