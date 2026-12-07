<?php

namespace App\Filament\Resources\PartnerCategories;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\PartnerCategories\Pages\ManagePartnerCategories;
use App\Filament\Support\Fields;
use App\Filament\Support\Translatable;
use App\Modules\Partners\Models\PartnerCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class PartnerCategoryResource extends BaseResource
{
    protected static ?string $model = PartnerCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Partner Management';

    protected static ?string $navigationLabel = 'Partner Categories';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Fields::title('name')->label('Name')->maxLength(120),
            Fields::slug('', 'slug')->maxLength(120)->helperText('Used in Partner Network filters.'),
            Textarea::make('description')->rows(2)->maxLength(500)->columnSpanFull(),
            Toggle::make('is_active')->label('Available in the partner form')->default(true),
            Translatable::section([
                'name' => TextInput::make('ms_name')->label('Name')->maxLength(120),
                'description' => Textarea::make('ms_description')->label('Description')->rows(2)->maxLength(500),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (PartnerCategory $r) => $r->slug),
                TextColumn::make('partners_count')->counts('partners')->label('Partners'),
                ToggleColumn::make('is_active')->label('Active')->disabled(fn () => ! auth()->user()->can('partners.manage')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (PartnerCategory $r) => auth()->user()->can('delete', $r) && ! $r->partners()->exists())
                    ->modalDescription('Only unused categories can be deleted. Deactivate it instead to hide it from the form.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartnerCategories::route('/')];
    }
}
