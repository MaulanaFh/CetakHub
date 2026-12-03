<?php

namespace App\Enums;

enum ProductionStatus: string
{
    case WaitingQueue = 'waiting_queue';
    case Printing = 'printing';
    case Finishing = 'finishing';
    case Completed = 'completed';
}
