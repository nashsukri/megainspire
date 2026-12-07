<?php

namespace App\Policies;

class SettingPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'settings.manage';

    protected string $managePermission = 'settings.manage';
}
