<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Immutable audit trail of review decisions. */
class StatusHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistory';

    protected static ?string $title = 'Status history';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, g:i a'),
                TextColumn::make('from_status')->label('From')->placeholder('—'),
                TextColumn::make('to_status')->label('To')->badge(),
                TextColumn::make('changedBy.name')->label('By')->placeholder('Applicant (website)'),
                TextColumn::make('remarks')->wrap()->placeholder('—'),
            ]);
    }
}
