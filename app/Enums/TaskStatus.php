<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskStatus: string
{
    case INCOMPLETE = 'incomplete';
    case ASSIGNED = 'assigned';
    case PAUSED = 'paused';
    case COMPLETED = 'completed';
}
