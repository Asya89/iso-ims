<?php

namespace App\Enums\Iso22000;

enum AuditChecklistArea: string
{
    case Process = 'process';
    case Haccp = 'haccp';
    case Prp = 'prp';
    case Ccp = 'ccp';
    case Oprp = 'oprp';
}
