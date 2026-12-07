<?php

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PartnerService extends Pivot
{
    protected $table = 'partner_services';

    public $incrementing = true;
}
