<?php

namespace App\Enums\Iso27001;

enum CiaImpact: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
