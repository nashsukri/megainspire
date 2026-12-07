<?php

namespace App\Filament\Resources\InquiryActivities\Pages;

use App\Filament\Resources\InquiryActivities\InquiryActivityResource;
use App\Modules\Crm\Enums\ActivityType;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInquiryActivities extends ListRecords
{
    protected static string $resource = InquiryActivityResource::class;

    public function getSubheading(): ?string
    {
        return 'Calls, emails, meetings and scheduled follow-ups. Log new records from an inquiry.';
    }

    public function getTabs(): array
    {
        $open = fn (Builder $query) => $query->where('type', ActivityType::FollowUp)->whereNull('completed_at');

        return [
            'due' => Tab::make('Open follow-ups')->modifyQueryUsing(fn (Builder $query) => $open($query)->reorder('due_at')),
            'overdue' => Tab::make('Overdue')->badgeColor('danger')
                ->badge(fn () => $open(InquiryActivityResource::getEloquentQuery())->where('due_at', '<', now())->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $open($query)->where('due_at', '<', now())->reorder('due_at')),
            'mine' => Tab::make('Mine')->modifyQueryUsing(fn (Builder $query) => $query->where('user_id', auth()->id())),
            'all' => Tab::make('All records'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'due';
    }
}
