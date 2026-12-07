<?php

namespace App\Policies;

class ContactMessagePolicy extends PermissionPolicy
{
    protected string $viewPermission = 'contact_messages.manage';

    protected string $managePermission = 'contact_messages.manage';
}
