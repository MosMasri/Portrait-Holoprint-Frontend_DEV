<?php

namespace App\Filament\Resources\HologramSizes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class HologramSizesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Size')
                    ->weight('bold'),
                TextColumn::make('price_in_cents')
                    ->label('Price')
                    ->money('EUR', divideBy: 100),
                TextColumn::make('orders_count')
                    ->label('Ordered')
                    ->counts('hologramOrders')
                    ->suffix('×'),
                ToggleColumn::make('is_available')
                    ->label('On website'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
