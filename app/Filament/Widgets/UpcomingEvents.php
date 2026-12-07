<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Events\EventResource;
use App\Modules\Events\Models\Event;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UpcomingEvents extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Upcoming Events';

    public static function canView(): bool
    {
        return EventResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Event::query()
                ->where(fn (Builder $q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()))
                ->orderBy('starts_at'))
            ->paginated([5])
            ->emptyStateHeading('No upcoming events')
            ->recordUrl(fn (Event $record) => auth()->user()->can('update', $record) ? EventResource::getUrl('edit', ['record' => $record]) : null)
            ->columns([
                TextColumn::make('title')->label('Event')->wrap()->description(fn (Event $r) => $r->isPublished() ? null : $r->status->getLabel()),
                TextColumn::make('starts_at')->label('Date')->dateTime('j M Y, g:i a'),
                TextColumn::make('registration_status')->label('Registration')->badge(),
            ]);
    }
}
