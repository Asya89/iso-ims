<?php

namespace App\Enums;

enum AppNotificationType: string
{
    case Assignment = 'assignment';
    case UpcomingDeadline = 'upcoming_deadline';
    case Overdue = 'overdue';
}
