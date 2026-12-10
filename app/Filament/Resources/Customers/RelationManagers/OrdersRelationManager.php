<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('id')
                    ->label('#'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('amount_in_cents')
                    ->label('Amount')
                    ->money('EUR', divideBy: 100),
                TextColumn::make('hologramOrder.size_name')
                    ->label('Hologram')
                    ->badge()
                    ->color('warning')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Ordered')
                    ->dateTime('d-m-Y H:i'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('View order')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
