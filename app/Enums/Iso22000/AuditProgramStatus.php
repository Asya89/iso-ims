<?php

namespace App\Enums\Iso22000;

enum AuditProgramStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
}
