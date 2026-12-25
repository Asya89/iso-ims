<?php

namespace App\Enums\Iso27001;

enum AuditChecklistResult: string
{
    case Pending = 'pending';
    case Conforming = 'conforming';
    case Nonconforming = 'nonconforming';
    case NotApplicable = 'not_applicable';
}
