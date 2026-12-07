<?php

namespace App\Filament\Resources\Partners\Tables;

use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Partners\Enums\ApplicantType;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference_no')->label('Reference')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->searchable()->sortable()
                    ->description(fn ($record) => $record->contact_person),
                TextColumn::make('applicant_type')->badge()->color('gray')->toggleable(),
                TextColumn::make('categories.name')->label('Categories')->badge()->limitList(2)->expandableLimitedList(),
                TextColumn::make('state')->sortable()->toggleable(),
                TextColumn::make('status')->badge()->sortable(),
                IconColumn::make('is_publicly_listed')->label('Listed')->boolean()->toggleable(),
                TextColumn::make('email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Submitted')->dateTime('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('categories')->relationship('categories', 'name')->multiple()->preload(),
                SelectFilter::make('state')->options(MalaysianState::class),
                SelectFilter::make('applicant_type')->options(ApplicantType::class),
                TernaryFilter::make('is_publicly_listed')->label('Listed publicly'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
