<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Partners\PartnerResource;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingPartnerApplications extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Pending Partner Applications';

    public static function canView(): bool
    {
        return PartnerResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Partner::query()->whereIn('status', PartnerStatus::pending())->oldest())
            ->paginated([5])
            ->emptyStateHeading('No applications waiting')
            ->recordUrl(fn (Partner $record) => PartnerResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference_no')->label('Reference'),
                TextColumn::make('name')->label('Applicant'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Submitted')->since(),
            ]);
    }
}
