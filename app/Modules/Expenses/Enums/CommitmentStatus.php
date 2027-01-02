<?php

namespace App\Modules\Expenses\Enums;

enum CommitmentStatus
{
    case Paid;
    case Due;
    case Overdue;
}
