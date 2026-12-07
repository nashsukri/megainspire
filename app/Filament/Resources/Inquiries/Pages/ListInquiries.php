<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Modules\Crm\Enums\InquiryStatus;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInquiries extends ListRecords
{
    protected static string $resource = InquiryResource::class;

    public function getTabs(): array
    {
        $user = auth()->user();
        $base = fn () => InquiryResource::getEloquentQuery();
        $closed = array_map(fn ($s) => $s->value, [InquiryStatus::Confirmed, InquiryStatus::Lost, InquiryStatus::Cancelled]);

        $tabs = [
            'open' => Tab::make('Open')->modifyQueryUsing(fn (Builder $query) => $query->open()),
            'new' => Tab::make('New')
                ->badge(fn () => $base()->where('status', InquiryStatus::New)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', InquiryStatus::New)),
        ];

        if ($user->can('inquiries.assign')) {
            $tabs['unassigned'] = Tab::make('Unassigned')
                ->badge(fn () => $base()->open()->whereNull('assigned_to')->count() ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->open()->whereNull('assigned_to'));
        }

        return $tabs + [
            'mine' => Tab::make('Assigned to me')->modifyQueryUsing(fn (Builder $query) => $query->where('assigned_to', $user->getKey())),
            'closed' => Tab::make('Closed')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $closed)),
            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'open';
    }
}
