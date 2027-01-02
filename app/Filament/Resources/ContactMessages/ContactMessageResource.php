<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Support\ContactButtons;
use App\Modules\Crm\Enums\ContactMessageStatus;
use App\Modules\Crm\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** General messages from the Contact Us form (proposal requests are Inquiries). */
class ContactMessageResource extends BaseResource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Management';

    protected static ?string $navigationLabel = 'Contact Messages';

    protected static ?int $navigationSort = 60;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function getNavigationBadge(): ?string
    {
        $count = ContactMessage::where('status', ContactMessageStatus::New)->count();

        return $count ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Message')->columns(3)->columnSpanFull()->schema([
                ContactButtons::make(),
                TextEntry::make('name'),
                TextEntry::make('email')->copyable()->url(fn (ContactMessage $r) => 'mailto:'.$r->email),
                TextEntry::make('phone')->copyable()->placeholder('—'),
                TextEntry::make('subject')->columnSpanFull()->placeholder('—'),
                TextEntry::make('message')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
                TextEntry::make('created_at')->label('Received')->dateTime('j M Y, g:i a'),
                TextEntry::make('status')->badge(),
                TextEntry::make('handler.name')->label('Handled by')->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (ContactMessage $r) => $r->email),
                TextColumn::make('subject')->searchable()->limit(60)->placeholder('—')
                    ->description(fn (ContactMessage $r) => str($r->message)->limit(90)),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Received')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(ContactMessageStatus::class)])
            ->recordActions([ViewAction::make(), ...self::statusActions()]);
    }

    /** @return list<Action> */
    public static function statusActions(): array
    {
        return [
            self::statusAction('markReplied', ContactMessageStatus::Replied, 'Mark replied', Heroicon::OutlinedCheck, 'success'),
            self::statusAction('archive', ContactMessageStatus::Archived, 'Archive', Heroicon::OutlinedArchiveBox, 'gray'),
        ];
    }

    private static function statusAction(string $name, ContactMessageStatus $status, string $label, Heroicon $icon, string $color): Action
    {
        return Action::make($name)->label($label)->icon($icon)->color($color)
            ->visible(fn (ContactMessage $record) => $record->status !== $status && auth()->user()->can('update', $record))
            ->action(fn (ContactMessage $record) => $record->update([
                'status' => $status, 'handled_by' => auth()->id(), 'handled_at' => now(),
            ]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }
}
