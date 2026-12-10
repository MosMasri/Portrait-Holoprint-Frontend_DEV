<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\HologramOrders\HologramOrderResource;
use App\Models\HologramOrder;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HologramOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'hologramOrders';

    protected static ?string $title = 'Hologram orders';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (HologramOrder $record): string => HologramOrderResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('No hologram orders yet')
            ->columns([
                TextColumn::make('id')
                    ->label('#'),
                TextColumn::make('size_name')
                    ->label('Size')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('price_in_cents')
                    ->label('Price')
                    ->money('EUR', divideBy: 100),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('city')
                    ->label('Delivery')
                    ->description(fn (HologramOrder $record): string => $record->address_line),
                TextColumn::make('paid_at')
                    ->label('Paid')
                    ->dateTime('d-m-Y H:i')
                    ->placeholder('Not paid'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('View hologram order')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (HologramOrder $record): string => HologramOrderResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
