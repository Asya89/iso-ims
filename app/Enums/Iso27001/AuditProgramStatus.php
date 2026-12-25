<?php

namespace App\Enums\Iso27001;

enum AuditProgramStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
}
