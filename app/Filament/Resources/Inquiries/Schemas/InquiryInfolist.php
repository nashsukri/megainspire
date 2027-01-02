<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use App\Filament\Support\ContactButtons;
use App\Modules\Core\Models\Document;
use App\Modules\Crm\Models\Inquiry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Number;

final class InquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            ContactButtons::make(),
            Group::make()->columnSpan(2)->schema([
                Section::make('Requirement')->columns(2)->schema([
                    TextEntry::make('division.name')->label('Division')->placeholder('—'),
                    TextEntry::make('service.name')->label('Service')->placeholder('Not specified'),
                    IconEntry::make('includes_digital_solutions')->label('Digital Event Solutions requested')->boolean(),
                    TextEntry::make('event_name')->placeholder('—'),
                    TextEntry::make('proposed_date')->date('j F Y')->placeholder('—'),
                    TextEntry::make('proposed_location')->placeholder('—'),
                    TextEntry::make('estimated_participants')->numeric()->placeholder('—'),
                    TextEntry::make('budget_range')->placeholder('—'),
                    TextEntry::make('additional_requirements')->columnSpanFull()->placeholder('—')
                        ->extraAttributes(['class' => 'whitespace-pre-line']),
                ]),
                Section::make('Attachments')
                    ->visible(fn (Inquiry $record) => $record->documents()->exists())
                    ->schema([
                        RepeatableEntry::make('documents')->hiddenLabel()->contained(false)->schema([
                            TextEntry::make('original_name')->hiddenLabel()
                                ->icon(Heroicon::OutlinedPaperClip)->color('primary')
                                ->url(fn (Document $record) => route('files.document', $record))
                                ->suffix(fn (Document $record) => ' ('.Number::fileSize((int) $record->size).')'),
                        ]),
                    ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Section::make('Client')->schema([
                    TextEntry::make('full_name')->label('Name'),
                    TextEntry::make('company_name')->label('Company')->placeholder('—'),
                    TextEntry::make('email')->copyable()->url(fn (Inquiry $r) => 'mailto:'.$r->email),
                    TextEntry::make('phone')->copyable()->url(fn (Inquiry $r) => 'tel:'.preg_replace('/[^0-9+]/', '', (string) $r->phone)),
                    TextEntry::make('customer.full_name')->label('Customer record')
                        ->url(fn (Inquiry $r) => $r->customer && auth()->user()->can('view', $r->customer)
                            ? url('/admin/customers/'.$r->customer_id) : null)
                        ->placeholder('—'),
                ]),
                Section::make('Pipeline')->schema([
                    TextEntry::make('status')->badge(),
                    TextEntry::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                    TextEntry::make('assigned_at')->dateTime('j M Y, g:i a')->placeholder('—'),
                    TextEntry::make('last_contacted_at')->dateTime('j M Y, g:i a')->placeholder('Not yet'),
                    TextEntry::make('lost_reason')->visible(fn (Inquiry $r) => filled($r->lost_reason)),
                    TextEntry::make('created_at')->label('Received')->dateTime('j M Y, g:i a'),
                    TextEntry::make('locale')->label('Language')->formatStateUsing(fn (?string $state) => $state === 'ms' ? 'Bahasa Melayu' : 'English'),
                ]),
                Section::make('Consent')->collapsible()->collapsed()->schema([
                    RepeatableEntry::make('consents')->hiddenLabel()->contained(false)->schema([
                        TextEntry::make('consent_type')->hiddenLabel()
                            ->formatStateUsing(fn ($state, $record) => (is_object($state) && method_exists($state, 'getLabel') ? $state->getLabel() : $state).': '.($record->granted ? 'Yes' : 'No'))
                            ->helperText(fn ($record) => $record->created_at?->format('j M Y, g:i a')),
                    ]),
                ]),
            ]),
        ]);
    }
}
