<?php

namespace App\Enums\Iso22000;

enum RegisterRecordStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';
    case Archived = 'archived';
}
