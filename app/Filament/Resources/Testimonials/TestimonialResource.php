<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Support\Fields;
use App\Modules\Cms\Models\Testimonial;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Only genuine testimonials given with the author's consent. A testimonial cannot be
 * published unless consent is recorded (also enforced by Testimonial::scopeDisplayable()).
 */
class TestimonialResource extends BaseResource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?int $navigationSort = 90;

    protected static ?string $recordTitleAttribute = 'author_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Testimonial')->columns(2)->columnSpanFull()->schema([
                Textarea::make('quote')->required()->rows(4)->maxLength(1000)->columnSpanFull(),
                TextInput::make('author_name')->required()->maxLength(120),
                TextInput::make('author_title')->label('Position')->maxLength(120),
                TextInput::make('organisation')->maxLength(160),
                Select::make('portfolio_project_id')->label('Related project')->relationship('project', 'title')->searchable()->preload(),
                Select::make('rating')->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1'])->placeholder('No rating'),
                Fields::image('avatar_path', 'testimonials', 2048)->label('Photo')->avatar(),
            ]),
            Section::make('Consent and publishing')->columns(2)->columnSpanFull()->schema([
                Checkbox::make('consent_obtained')
                    ->label('The author gave written consent to publish this testimonial, their name and photo')
                    ->live()->columnSpanFull(),
                Toggle::make('is_published')->label('Show on the website')
                    ->disabled(fn (Get $get) => ! $get('consent_obtained'))
                    ->dehydrateStateUsing(fn ($state, Get $get) => $state && $get('consent_obtained'))
                    ->helperText('Requires recorded consent.'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('author_name')->searchable()->description(fn (Testimonial $r) => $r->organisation),
                TextColumn::make('quote')->limit(80)->wrap(),
                IconColumn::make('consent_obtained')->label('Consent')->boolean(),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTestimonials::route('/'),
            'create' => CreateTestimonial::route('/create'),
            'edit' => EditTestimonial::route('/{record}/edit'),
        ];
    }
}
