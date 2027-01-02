<?php

namespace App\Modules\Expenses\Enums;

enum CompanyRole: string
{
    /** Sees every expense of the company and records repayments. */
    case Manager = 'manager';

    /** Records expenses for the company and sees only their own. */
    case Member = 'member';
}
