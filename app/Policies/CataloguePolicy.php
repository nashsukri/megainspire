<?php

namespace App\Policies;

class CataloguePolicy extends PermissionPolicy
{
    protected string $viewPermission = 'catalogue.manage';

    protected string $managePermission = 'catalogue.manage';
}
