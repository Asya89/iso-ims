<?php

namespace App\Enums\Iso27001;

enum AuditFindingClassification: string
{
    case Conformity = 'conformity';
    case Nonconformity = 'nonconformity';
    case Observation = 'observation';
    case Opportunity = 'opportunity';
}
