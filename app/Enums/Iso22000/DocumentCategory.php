<?php

namespace App\Enums\Iso22000;

enum DocumentCategory: string
{
    case Policy = 'policy';
    case Procedure = 'procedure';
    case WorkInstruction = 'work_instruction';
    case Record = 'record';
    case Form = 'form';
    case Manual = 'manual';
    case Other = 'other';
}
