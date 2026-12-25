<?php

namespace App\Enums;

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
