<?php

namespace App\Policies;

class PartnerCategoryPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'partners.view';

    protected string $managePermission = 'partners.manage';
}
