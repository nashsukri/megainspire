<?php

namespace App\Policies;

class RolePolicy extends PermissionPolicy
{
    protected string $viewPermission = 'roles.manage';

    protected string $managePermission = 'roles.manage';
}
