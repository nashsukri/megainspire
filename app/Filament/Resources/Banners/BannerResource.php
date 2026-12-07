<?php

namespace App\Filament\Resources\Banners;

use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Filament\Resources\BaseResource;
use App\Filament\Support\Fields;
use App\Modules\Cms\Models\Banner;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class BannerResource extends BaseResource
{
    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'title';

    public const PLACEMENTS = ['home_hero' => 'Homepage hero background'];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Banner')->columns(2)->columnSpanFull()->schema([
                Select::make('placement')->options(self::PLACEMENTS)->default('home_hero')->required()->native(false),
                TextInput::make('title')->label('Internal name / alt text')->required()->maxLength(200),
                Fields::image('image_path', 'banners', 6144)->label('Image (desktop)')->required()
                    ->helperText('Landscape photo, at least 1920 × 1080 px. Use real, licensed photography only.'),
                Fields::image('mobile_image_path', 'banners')->label('Image (mobile, optional)'),
                TextInput::make('subtitle')->maxLength(200),
                TextInput::make('cta_label')->label('Button label')->maxLength(60),
                TextInput::make('cta_url')->label('Button link')->maxLength(500)->rule('regex:/^(\/|https:\/\/)/')
                    ->helperText('A site path such as /get-a-proposal, or an https link.'),
            ]),
            Section::make('Schedule')->columns(3)->columnSpanFull()->schema([
                DateTimePicker::make('starts_at')->seconds(false),
                DateTimePicker::make('ends_at')->seconds(false)->after('starts_at'),
                Toggle::make('is_active')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image_path')->label('')->disk('public')->imageHeight(48),
                TextColumn::make('title')->searchable(),
                TextColumn::make('placement')->formatStateUsing(fn (string $state) => self::PLACEMENTS[$state] ?? $state),
                TextColumn::make('starts_at')->dateTime('j M Y')->placeholder('—'),
                TextColumn::make('ends_at')->dateTime('j M Y')->placeholder('—'),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBanners::route('/'),
            'create' => CreateBanner::route('/create'),
            'edit' => EditBanner::route('/{record}/edit'),
        ];
    }
}
