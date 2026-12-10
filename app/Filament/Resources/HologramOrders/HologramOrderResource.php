<?php

namespace App\Filament\Resources\HologramOrders;

use App\Enums\OrderStatus;
use App\Filament\Resources\HologramOrders\Pages\EditHologramOrder;
use App\Filament\Resources\HologramOrders\Pages\ListHologramOrders;
use App\Filament\Resources\HologramOrders\Pages\ViewHologramOrder;
use App\Filament\Resources\HologramOrders\Schemas\HologramOrderForm;
use App\Filament\Resources\HologramOrders\Schemas\HologramOrderInfolist;
use App\Filament\Resources\HologramOrders\Tables\HologramOrdersTable;
use App\Models\HologramOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HologramOrderResource extends Resource
{
    protected static ?string $model = HologramOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'Hologram orders';

    protected static ?string $modelLabel = 'hologram order';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Shows how many paid holograms still have to be made.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = HologramOrder::query()->where('status', OrderStatus::Paid)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return HologramOrderForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HologramOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HologramOrdersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHologramOrders::route('/'),
            'view' => ViewHologramOrder::route('/{record}'),
            'edit' => EditHologramOrder::route('/{record}/edit'),
        ];
    }
}
