<?php

namespace App\Enums\Iso22000;

enum AuditChecklistResult: string
{
    case Pending = 'pending';
    case Conforming = 'conforming';
    case Nonconforming = 'nonconforming';
    case NotApplicable = 'not_applicable';
}
