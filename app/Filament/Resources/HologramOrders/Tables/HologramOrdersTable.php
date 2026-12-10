<?php

namespace App\Filament\Resources\HologramOrders\Tables;

use App\Enums\OrderStatus;
use App\Models\HologramOrder;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HologramOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Customer')
                    ->description(fn (HologramOrder $record): string => $record->phone)
                    ->searchable(['name', 'email', 'phone']),
                TextColumn::make('size_name')
                    ->label('Size')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('price_in_cents')
                    ->label('Price')
                    ->money('EUR', divideBy: 100)
                    ->sortable(),
                TextColumn::make('city')
                    ->label('Delivery')
                    ->description(fn (HologramOrder $record): string => $record->address_line)
                    ->searchable(['city', 'address_line', 'postal_code']),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label('Paid')
                    ->dateTime('d-m-Y H:i')
                    ->sortable()
                    ->placeholder('Not paid'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(OrderStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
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
