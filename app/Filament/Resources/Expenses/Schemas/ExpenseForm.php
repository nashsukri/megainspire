<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Filament\Resources\PaymentSources\PaymentSourceResource;
use App\Filament\Support\FormErrors;
use App\Modules\Expenses\Actions\SavePaymentSource;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\CategoryChoices;
use App\Modules\Expenses\Support\Ledgers;
use App\Modules\Expenses\Support\PaymentChoices;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Quickest fields first, with the phone's own number pad, pickers and camera. */
final class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                self::amount()->autofocus(fn (string $operation) => $operation === 'create'),
                DatePicker::make('spent_on')->label('Date')->required()->default(today())
                    ->maxDate(fn () => today()->addDay()),
                ToggleButtons::make('ledger')->label('Whose expense is it?')->inline()->required()->live()->columnSpanFull()
                    ->options(fn (?Expense $record) => Ledgers::options(auth()->user(), current: $record?->company_id))
                    ->icons(self::ledgerIcons(...))
                    // Only the person who recorded it can move an expense somewhere else.
                    ->disabled(fn (?Expense $record) => $record !== null && $record->user_id !== auth()->id())
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        if (! array_key_exists((string) $get('category'), ExpenseCategory::options(self::isCompany($get)))) {
                            $set('category', null);
                        }
                    }),
                self::category(),
                TextInput::make('merchant')->label('Paid to')->maxLength(160)->placeholder('Shop, supplier or person'),
                self::paidWith()->default(PaymentMethod::Cash->value),
                Toggle::make('paid_personally')->label('I used my own money')->inline(false)
                    ->helperText('The company still has to pay this back.')
                    ->visible(fn (Get $get) => self::isCompany($get)),
                self::receipt(),
                Hidden::make('receipt_name'),
                Textarea::make('notes')->rows(2)->maxLength(2000)->columnSpanFull(),
            ]),
        ]);
    }

    public static function amount(): TextInput
    {
        return TextInput::make('amount')->prefix('RM')->required()
            ->inputMode('decimal')->placeholder('0.00')
            ->stripCharacters([',', ' '])
            ->rules(['numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'])
            ->validationMessages(['gt' => 'Enter an amount above zero.']);
    }

    /** Tiles with an icon, the ones used most first; phones show two rows until "Show all" is tapped. */
    public static function category(): ToggleButtons
    {
        $categories = fn (Get $get) => CategoryChoices::byUse(auth()->user(), self::isCompany($get));

        return ToggleButtons::make('category')->required()->columnSpanFull()
            ->options(fn (Get $get) => $categories($get)->mapWithKeys(fn (ExpenseCategory $category) => [$category->value => $category->shortLabel()])->all())
            ->icons(fn (Get $get) => $categories($get)->mapWithKeys(fn (ExpenseCategory $category) => [$category->value => $category->getIcon()])->all())
            ->extraAttributes(['class' => 'mi-tiles mi-tiles-fold'])
            ->extraFieldWrapperAttributes(['x-data' => '{ all: false }', 'x-bind:class' => "{ 'mi-show-all': all }"])
            ->belowContent(Action::make('showAllCategories')->label('Show all')->link()->icon(Heroicon::OutlinedSquares2x2)
                ->extraAttributes(['class' => 'mi-show-all-btn'])->alpineClickHandler('all = true'));
    }

    /**
     * The user's own cards and wallets and the general kinds; a new one can be added without leaving the form.
     *
     * @param  ?Closure(?Model): ?string  $current  the choice to keep in the list; the record's own unless given
     */
    public static function paidWith(?Closure $current = null): ToggleButtons
    {
        $current ??= fn (?Model $record) => $record instanceof Expense || $record instanceof Commitment ? PaymentChoices::of($record) : null;

        return ToggleButtons::make('payment_method')->label('Paid with')->required()->inline()->columnSpanFull()
            ->options(fn (?Model $record) => PaymentChoices::options(auth()->user(), $current($record)))
            ->icons(fn (?Model $record) => PaymentChoices::icons(auth()->user(), $current($record)))
            ->belowContent(Action::make('addWayToPay')->label('Add card or wallet')->link()->icon(Heroicon::OutlinedPlus)
                ->modalHeading('Add card or wallet')->modalSubmitActionLabel('Add')->modalWidth('md')
                ->authorize(fn () => PaymentSourceResource::canCreate())
                ->schema(PaymentSourceResource::fields())
                ->action(function (array $data, ToggleButtons $component, Action $action): void {
                    $source = FormErrors::under("mountedActions.{$action->getNestingIndex()}.data", fn () => app(SavePaymentSource::class)->handle($data, auth()->user()));
                    $component->state(PaymentChoices::key($source));
                }));
    }

    /** @return array<int|string, Heroicon> */
    public static function ledgerIcons(ToggleButtons $component): array
    {
        return array_replace(
            array_fill_keys(array_keys($component->getOptions()), Heroicon::OutlinedBuildingOffice),
            [Ledgers::PERSONAL => Heroicon::OutlinedUser],
        );
    }

    public static function receipt(): FileUpload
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
            ->getUploadedFileUsing(fn (?Model $record, string $file) => $record instanceof Expense && $file === $record->receipt_path ? [
                'name' => $record->receipt_name ?? basename($file),
                'size' => Storage::disk(Expense::RECEIPT_DISK)->size($file),
                'type' => Storage::disk(Expense::RECEIPT_DISK)->mimeType($file),
                'url' => route('files.expense-receipt', $record),
            ] : null);
    }

    public static function isCompany(Get $get): bool
    {
        return filled($get('ledger')) && $get('ledger') !== Ledgers::PERSONAL;
    }
}
