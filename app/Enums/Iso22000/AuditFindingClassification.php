<?php

namespace App\Enums\Iso22000;

enum AuditFindingClassification: string
{
    case Conformity = 'conformity';
    case Nonconformity = 'nonconformity';
    case Observation = 'observation';
}
