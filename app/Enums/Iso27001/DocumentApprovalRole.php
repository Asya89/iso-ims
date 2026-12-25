<?php

namespace App\Enums\Iso27001;

enum DocumentApprovalRole: string
{
    case Reviewer = 'reviewer';
    case Approver = 'approver';
}
