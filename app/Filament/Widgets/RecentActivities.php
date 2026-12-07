<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\InquiryActivities\InquiryActivityResource;
use App\Modules\Crm\Models\InquiryActivity;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Latest follow-up records on inquiries the user may see. */
class RecentActivities extends TableWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'Recent Activities';

    public static function canView(): bool
    {
        return InquiryResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => InquiryActivityResource::getEloquentQuery()->latest())
            ->paginated([5])
            ->emptyStateHeading('No activity yet')
            ->recordUrl(fn (InquiryActivity $record) => InquiryResource::getUrl('view', ['record' => $record->inquiry_id]))
            ->columns([
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('subject')->placeholder('—')->wrap()
                    ->description(fn (InquiryActivity $r) => $r->inquiry?->reference_no),
                TextColumn::make('user.name')->label('By'),
                TextColumn::make('created_at')->label('When')->since(),
            ]);
    }
}
