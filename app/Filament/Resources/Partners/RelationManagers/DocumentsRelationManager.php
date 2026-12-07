<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Modules\Partners\Enums\PartnerDocumentType;
use App\Modules\Partners\Models\PartnerDocument;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Number;

/** Read-only list of the applicant's documents; downloads are authorised and audited by the controller. */
class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->defaultSort('type')
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('original_name')->label('File')->searchable()->wrap(),
                TextColumn::make('size')->formatStateUsing(fn (int $state) => Number::fileSize($state, 1)),
                TextColumn::make('created_at')->label('Uploaded')->dateTime('j M Y'),
            ])
            ->filters([
                SelectFilter::make('type')->options(PartnerDocumentType::class),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (PartnerDocument $record) => route('files.partner-document', $record))
                    ->visible(fn () => auth()->user()->can('downloadDocuments', $this->getOwnerRecord())),
            ]);
    }
}
