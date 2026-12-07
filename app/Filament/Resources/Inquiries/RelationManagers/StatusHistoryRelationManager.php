<?php

namespace App\Filament\Resources\Inquiries\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StatusHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistory';

    protected static ?string $title = 'Status history';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->can('view', $ownerRecord);
    }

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
                TextColumn::make('from_status')->label('From')->badge()->placeholder('—'),
                TextColumn::make('to_status')->label('To')->badge(),
                TextColumn::make('changedBy.name')->label('By')->placeholder('Website'),
                TextColumn::make('remarks')->wrap()->placeholder('—'),
            ]);
    }
}
