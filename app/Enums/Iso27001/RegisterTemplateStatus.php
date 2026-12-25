<?php

namespace App\Enums\Iso27001;

enum RegisterTemplateStatus: string
{
    case Draft = 'draft';
    case Available = 'available';
}
