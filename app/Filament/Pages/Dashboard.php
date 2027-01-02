<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/** Home screen of InspireONE: a greeting, what is waiting (StartHere), then figures and lists. */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        $hour = now(config('app.timezone'))->hour;
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        return $greeting.', '.strtok(auth()->user()->name, ' ');
    }

    public function getSubheading(): string
    {
        return now(config('app.timezone'))->format('l, j F Y');
    }
}
