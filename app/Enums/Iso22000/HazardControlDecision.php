<?php

namespace App\Enums\Iso22000;

enum HazardControlDecision: string
{
    case Undecided = 'undecided';
    case Ccp = 'ccp';
    case Oprp = 'oprp';
    case Prp = 'prp';
    case NotSignificant = 'not_significant';
}
