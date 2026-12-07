<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Filament\Resources\BclLinks\BclLinkResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/** Per-event BCL links (one per type). */
class BclLinksRelationManager extends RelationManager
{
    protected static string $relationship = 'bclLinks';

    protected static ?string $title = 'BCL links';

    public function form(Schema $schema): Schema
    {
        return BclLinkResource::form($schema, withEvent: false);
    }

    public function table(Table $table): Table
    {
        return BclLinkResource::table($table)
            ->headerActions([BclLinkResource::createAction()])
            ->recordActions(BclLinkResource::rowActions());
    }
}
