<?php

namespace App\Enums\Iso22000;

enum HazardType: string
{
    case Biological = 'biological';
    case Chemical = 'chemical';
    case Physical = 'physical';
    case Allergen = 'allergen';
}
