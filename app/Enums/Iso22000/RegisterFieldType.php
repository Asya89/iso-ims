<?php

namespace App\Enums\Iso22000;

enum RegisterFieldType: string
{
    case Text = 'text';
    case Number = 'number';
    case Date = 'date';
    case Time = 'time';
    case Datetime = 'datetime';
    case Dropdown = 'dropdown';
    case Checkbox = 'checkbox';
    case YesNo = 'yes_no';
    case File = 'file';
    case Measurement = 'measurement';
}
