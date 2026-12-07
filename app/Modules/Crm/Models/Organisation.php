<?php

namespace App\Modules\Crm\Models;

use App\Modules\Core\Concerns\Auditable;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(OrganisationFactory::class)]
class Organisation extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'registration_no', 'industry', 'website', 'email', 'phone', 'address', 'state'];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }
}
