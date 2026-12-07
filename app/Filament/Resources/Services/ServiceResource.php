<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Support\Fields;
use App\Filament\Support\SiteIcons;
use App\Filament\Support\Translatable;
use App\Modules\Catalogue\Models\Service;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class ServiceResource extends BaseResource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make('Content')->schema([
                    Fields::title('name')->label('Name')->maxLength(160),
                    Fields::slug('', 'slug')->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('business_division_id', $get('business_division_id')))
                        ->helperText('Unique within the division.'),
                    Textarea::make('summary')->rows(2)->maxLength(400),
                    Textarea::make('description')->rows(5)->maxLength(4000),
                ]),
                Translatable::section([
                    'name' => TextInput::make('ms_name')->label('Name')->maxLength(160),
                    'summary' => Textarea::make('ms_summary')->label('Summary')->rows(2)->maxLength(400),
                    'description' => Textarea::make('ms_description')->label('Description')->rows(5)->maxLength(4000),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Section::make('Placement')->schema([
                    Select::make('business_division_id')->label('Division')->relationship('division', 'name')->required()->native(false)
                        ->live()->afterStateUpdated(fn (Set $set) => $set('service_category_id', null)),
                    Select::make('service_category_id')->label('Category')
                        ->relationship('category', 'name', fn (Builder $query, Get $get) => $query->where('business_division_id', $get('business_division_id')))
                        ->native(false),
                    Select::make('icon')->options(SiteIcons::options())->native(false),
                    Toggle::make('is_active')->label('Shown on the website')->default(true),
                    Toggle::make('is_inquiry_selectable')->label('Selectable in the proposal form')->default(true),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->defaultGroup('division.name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category.name')->placeholder('—'),
                ToggleColumn::make('is_active')->label('Active'),
                ToggleColumn::make('is_inquiry_selectable')->label('In proposal form'),
            ])
            ->filters([SelectFilter::make('business_division_id')->label('Division')->relationship('division', 'name')])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Existing inquiries keep their details but lose the link to this service. Consider deactivating instead.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
