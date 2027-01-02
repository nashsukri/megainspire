<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Modules\Expenses\Models\Expense;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Support\Str;

final class ExpenseDetails
{
    public static function configure(Schema $schema): Schema
    {
        $hasPdf = fn (Expense $record) => Str::endsWith(Str::lower((string) $record->receipt_path), '.pdf');

        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 2, 'md' => 3])->schema([
                TextEntry::make('amount')->formatStateUsing(fn (string $state) => Expense::money($state))
                    ->size(TextSize::Large)->weight(FontWeight::Bold),
                TextEntry::make('spent_on')->label('Date')->date('j M Y'),
                TextEntry::make('ledger')->label('Personal / company')->state(fn (Expense $record) => $record->ledgerName()),
                TextEntry::make('category'),
                TextEntry::make('merchant')->label('Paid to')->placeholder('—'),
                TextEntry::make('payment_method')->label('Paid with')
                    ->formatStateUsing(fn (Expense $record) => $record->paidWithLabel()),
                TextEntry::make('user.name')->label('Recorded by')->hidden(fn (Expense $record) => $record->isPersonal()),
                TextEntry::make('claim')->label('Own money')->badge()
                    ->visible(fn (Expense $record) => $record->paid_personally)
                    ->state(fn (Expense $record) => $record->reimbursed_on ? 'Paid back '.$record->reimbursed_on->format('j M Y') : 'To be paid back')
                    ->color(fn (Expense $record) => $record->reimbursed_on ? 'success' : 'warning'),
                TextEntry::make('commitment')->label('Bill')
                    ->visible(fn (Expense $record) => $record->commitment_id !== null)
                    ->state(fn (Expense $record) => $record->commitment?->name.', '.$record->commitment_month?->format('F Y')),
                TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Receipt')->visible(fn (Expense $record) => $record->receipt_path !== null)->schema([
                ImageEntry::make('receipt_path')->hiddenLabel()->imageWidth('100%')->imageHeight('auto')
                    ->state(fn (Expense $record) => route('files.expense-receipt', $record))
                    ->extraImgAttributes(['style' => 'max-width: 32rem; object-fit: contain', 'alt' => 'Receipt'])
                    ->hidden($hasPdf),
                TextEntry::make('receipt_name')->hiddenLabel()->visible($hasPdf)->color('primary')
                    ->url(fn (Expense $record) => route('files.expense-receipt', $record)),
            ]),
        ]);
    }
}
