<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('phone')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('address_line')
                    ->label('Address')
                    ->searchable()
                    ->description(fn (Customer $record): ?string => filled($record->postal_code) ? $record->postal_code.' '.$record->city : null)
                    ->placeholder('—'),
                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->counts('orders')
                    ->sortable(),
                TextColumn::make('hologram_orders_count')
                    ->label('Holograms')
                    ->counts('hologramOrders')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Customer since')
                    ->dateTime('d-m-Y')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('The orders and hologram orders of this customer are kept.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('The orders and hologram orders of these customers are kept.'),
                ]),
            ]);
    }
}
