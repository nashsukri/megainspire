<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Inquiry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class NewInquiries extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'New Inquiries';

    public static function canView(): bool
    {
        return InquiryResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => InquiryResource::getEloquentQuery()->where('status', InquiryStatus::New)->with('division')->latest())
            ->paginated([5])
            ->emptyStateHeading('No new inquiries')
            ->recordUrl(fn (Inquiry $record) => InquiryResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference_no')->label('Reference'),
                TextColumn::make('full_name')->label('Client')->description(fn (Inquiry $r) => $r->company_name),
                TextColumn::make('division.short_name')->label('Division')->placeholder('—'),
                TextColumn::make('created_at')->label('Received')->since(),
            ]);
    }
}
