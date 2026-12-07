<?php

namespace App\Filament\Resources\PartnerDocuments;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\PartnerDocuments\Pages\ListPartnerDocuments;
use App\Filament\Resources\Partners\PartnerResource;
use App\Modules\Partners\Enums\PartnerDocumentType;
use App\Modules\Partners\Models\PartnerDocument;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use UnitEnum;

/** Read-only register of confidential partner documents (private disk, audited downloads). */
class PartnerDocumentResource extends BaseResource
{
    protected static ?string $model = PartnerDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Partner Management';

    protected static ?string $navigationLabel = 'Partner Documents';

    protected static ?int $navigationSort = 40;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->whereHas('partner'))
            ->columns([
                TextColumn::make('original_name')->label('File')->searchable()->wrap()
                    ->description(fn (PartnerDocument $r) => Number::fileSize((int) $r->size)),
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('partner.name')->label('Partner')->searchable()
                    ->description(fn (PartnerDocument $r) => $r->partner?->reference_no)
                    ->url(fn (PartnerDocument $r) => PartnerResource::getUrl('view', ['record' => $r->partner_id])),
                TextColumn::make('partner.status')->label('Partner status')->badge(),
                TextColumn::make('created_at')->label('Uploaded')->date('j M Y')->sortable(),
            ])
            ->filters([SelectFilter::make('type')->options(PartnerDocumentType::class)])
            ->recordActions([
                Action::make('download')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (PartnerDocument $r) => route('files.partner-document', $r))
                    ->visible(fn (PartnerDocument $r) => auth()->user()->can('downloadDocuments', $r->partner)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPartnerDocuments::route('/')];
    }
}
