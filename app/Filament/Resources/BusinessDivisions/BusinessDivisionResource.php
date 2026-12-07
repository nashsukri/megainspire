<?php

namespace App\Filament\Resources\BusinessDivisions;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\BusinessDivisions\Pages\EditBusinessDivision;
use App\Filament\Resources\BusinessDivisions\Pages\ListBusinessDivisions;
use App\Filament\Support\Fields;
use App\Filament\Support\SiteIcons;
use App\Filament\Support\Translatable;
use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Catalogue\Models\BusinessDivision;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The four divisions (3 core + Digital Event Solutions) are part of the business model and
 * routed by slug, so staff edit their content but cannot add, delete or re-slug them.
 */
class BusinessDivisionResource extends BaseResource
{
    protected static ?string $model = BusinessDivision::class;

    protected static ?string $recordRouteKeyName = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?string $navigationLabel = 'Business Divisions';

    protected static ?int $navigationSort = 50;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make('Content')->columns(2)->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('short_name')->maxLength(40),
                    TextInput::make('tagline')->maxLength(200)->columnSpanFull(),
                    Textarea::make('summary')->rows(3)->maxLength(500)->columnSpanFull(),
                    Textarea::make('description')->rows(6)->maxLength(4000)->columnSpanFull(),
                ]),
                Translatable::section([
                    'name' => TextInput::make('ms_name')->label('Name')->maxLength(120),
                    'tagline' => TextInput::make('ms_tagline')->label('Tagline')->maxLength(200),
                    'summary' => Textarea::make('ms_summary')->label('Summary')->rows(3)->maxLength(500),
                    'description' => Textarea::make('ms_description')->label('Description')->rows(6)->maxLength(4000),
                    'seo_title' => TextInput::make('ms_seo_title')->label('SEO title')->maxLength(70),
                    'seo_description' => Textarea::make('ms_seo_description')->label('Meta description')->rows(2)->maxLength(160),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Section::make('Settings')->schema([
                    TextInput::make('slug')->prefix('/solutions/')->disabled()->dehydrated(false),
                    Select::make('type')->options(DivisionType::class)->disabled()->dehydrated(false),
                    Select::make('icon')->options(SiteIcons::options())->native(false),
                    Fields::image('image_path', 'divisions')->label('Image'),
                    Toggle::make('is_active')->label('Shown on the website'),
                ]),
                Fields::seo(),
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
                TextColumn::make('name')->description(fn (BusinessDivision $r) => '/solutions/'.$r->slug),
                TextColumn::make('type')->badge(),
                TextColumn::make('services_count')->counts('services')->label('Services'),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (BusinessDivision $r) => url('/solutions/'.$r->slug))->openUrlInNewTab(),
                EditAction::make(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBusinessDivisions::route('/'),
            'edit' => EditBusinessDivision::route('/{record}/edit'),
        ];
    }
}
