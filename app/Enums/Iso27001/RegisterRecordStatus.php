<?php

namespace App\Enums\Iso27001;

enum RegisterRecordStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';
    case Archived = 'archived';
}
