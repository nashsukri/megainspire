<?php

namespace App\Policies;

class PortfolioPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'portfolio.view';

    protected string $managePermission = 'portfolio.manage';
}
