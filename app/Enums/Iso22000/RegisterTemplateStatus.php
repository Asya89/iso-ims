<?php

namespace App\Enums\Iso22000;

enum RegisterTemplateStatus: string
{
    case Draft = 'draft';
    case Available = 'available';
}
