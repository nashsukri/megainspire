<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

/** Quickest fields first, with the phone's own number pad, pickers and camera. */
final class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('amount')->prefix('RM')->required()->autofocus(fn (string $operation) => $operation === 'create')
                    ->inputMode('decimal')->placeholder('0.00')
                    ->stripCharacters([',', ' '])
                    ->rules(['numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'])
                    ->validationMessages(['gt' => 'Enter an amount above zero.']),
                DatePicker::make('spent_on')->label('Date')->required()->default(today())
                    ->maxDate(fn () => today()->addDay()),
                ToggleButtons::make('ledger')->label('Whose expense is it?')->inline()->required()->live()->columnSpanFull()
                    ->options(fn (?Expense $record) => self::ledgers($record))
                    // Only the person who recorded it can move an expense somewhere else.
                    ->disabled(fn (?Expense $record) => $record !== null && $record->user_id !== auth()->id())
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        if (! array_key_exists((string) $get('category'), ExpenseCategory::options(self::isCompany($get)))) {
                            $set('category', null);
                        }
                    }),
                Select::make('category')->required()
                    ->options(fn (Get $get) => ExpenseCategory::options(self::isCompany($get))),
                TextInput::make('merchant')->label('Paid to')->maxLength(160)->placeholder('Shop, supplier or person'),
                Select::make('payment_method')->label('Paid with')->required()
                    ->options(PaymentMethod::class)->default(PaymentMethod::Cash),
                Toggle::make('paid_personally')->label('I used my own money')->inline(false)
                    ->helperText('The company still has to pay this back.')
                    ->visible(fn (Get $get) => self::isCompany($get)),
                self::receipt(),
                Hidden::make('receipt_name'),
                Textarea::make('notes')->rows(2)->maxLength(2000)->columnSpanFull(),
            ]),
        ]);
    }

    private static function receipt(): FileUpload
    {
        return FileUpload::make('receipt_path')->label('Receipt')->columnSpanFull()
            ->helperText('Take a photo or choose a file (JPG, PNG, WebP or PDF).')
            ->disk(Expense::RECEIPT_DISK)->directory('expenses/receipts')->visibility('private')
            ->storeFileNamesIn('receipt_name')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
            ->maxSize(config('inspireone.uploads.max_kb'))
            // Phone photos are shrunk before they are uploaded: quick on mobile data, still readable.
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1600')->automaticallyResizeImagesToHeight('2400')
            ->automaticallyUpscaleImagesWhenResizing(false)
            // The browser may not claim somebody else's file as its own receipt.
            ->preventFilePathTampering()
            ->getUploadedFileUsing(fn (Expense $record, string $file) => $file === $record->receipt_path ? [
                'name' => $record->receipt_name ?? basename($file),
                'size' => Storage::disk(Expense::RECEIPT_DISK)->size($file),
                'type' => Storage::disk(Expense::RECEIPT_DISK)->mimeType($file),
                'url' => route('files.expense-receipt', $record),
            ] : null);
    }

    /** @return array<string, string> */
    private static function ledgers(?Expense $record): array
    {
        $companies = Company::query()
            ->where(fn ($query) => $query->forMember(auth()->user())->where('is_active', true))
            // Keeps the current choice when the company has been archived since.
            ->when($record?->company_id, fn ($query, int $id) => $query->orWhere('companies.id', $id))
            ->orderBy('name')->pluck('name', 'id');

        return collect([SaveExpense::PERSONAL => 'Personal'])->union($companies)->all();
    }

    private static function isCompany(Get $get): bool
    {
        return filled($get('ledger')) && $get('ledger') !== SaveExpense::PERSONAL;
    }
}
