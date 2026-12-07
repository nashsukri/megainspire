<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Auditable;

    protected $fillable = ['group', 'key', 'value', 'type'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
