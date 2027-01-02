<?php

namespace App\Filament\Widgets;

use App\Filament\Support\PhoneMenu;
use Filament\Widgets\Widget;

/** Top of the home screen: what is waiting, then shortcuts to the most common tasks. */
class StartHere extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected string $view = 'filament.phone.start-here';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return ['waiting' => PhoneMenu::waiting(), 'actions' => PhoneMenu::quickActions()];
    }
}
