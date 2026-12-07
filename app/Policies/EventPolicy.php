<?php

namespace App\Policies;

class EventPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'events.view';

    protected string $managePermission = 'events.manage';
}
