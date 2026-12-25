<?php

namespace App\Enums\Iso27001;

enum CapaSource: string
{
    case Audit = 'audit';
    case SecurityIncident = 'security_incident';
    case ControlFailure = 'control_failure';
    case Other = 'other';
}
