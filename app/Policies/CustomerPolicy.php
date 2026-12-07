<?php

namespace App\Policies;

class CustomerPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'customers.view';

    protected string $managePermission = 'customers.manage';
}
