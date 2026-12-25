<?php

namespace App\Enums\Iso22000;

enum CapaSource: string
{
    case Audit = 'audit';
    case CcpOprpDeviation = 'ccp_oprp_deviation';
    case Prp = 'prp';
    case Complaint = 'complaint';
    case Other = 'other';
}
