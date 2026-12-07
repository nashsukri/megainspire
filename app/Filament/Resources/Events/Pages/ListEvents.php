<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Modules\Core\Enums\PublishStatus;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    /** Upcoming / past use the event dates regardless of publishing status. */
    public function getTabs(): array
    {
        $upcoming = fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()));

        return [
            'all' => Tab::make('All'),
            'upcoming' => Tab::make('Upcoming')->modifyQueryUsing(fn (Builder $query) => $upcoming($query)->reorder('starts_at')),
            'past' => Tab::make('Past')->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '<', now())
                ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '<', now()))),
            'drafts' => Tab::make('Drafts')->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', PublishStatus::Published)),
        ];
    }
}
