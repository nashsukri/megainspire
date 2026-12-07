<?php

namespace App\Policies;

class ContentPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'content.view';

    protected string $managePermission = 'content.manage';
}
