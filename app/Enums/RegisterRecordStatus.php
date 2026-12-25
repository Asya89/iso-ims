<?php

namespace App\Enums;

enum RegisterRecordStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';
    case Archived = 'archived';
}
