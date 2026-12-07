<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Modules\Crm\Models\Inquiry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Inquiries from this customer that the current user is allowed to see. */
class InquiriesRelationManager extends RelationManager
{
    protected static string $relationship = 'inquiries';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return InquiryResource::canViewAny();
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->visibleTo(auth()->user()))
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Inquiry $record) => InquiryResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference_no')->label('Reference'),
                TextColumn::make('division.short_name')->label('Division')->placeholder('—'),
                TextColumn::make('event_name')->placeholder('—'),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextColumn::make('created_at')->label('Received')->date('j M Y'),
            ]);
    }
}
