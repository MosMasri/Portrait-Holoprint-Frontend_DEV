<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                ImageColumn::make('photo_paths')
                    ->label('Photos')
                    ->disk('local')
                    ->visibility('private')
                    ->circular()
                    ->stacked()
                    ->limit(3),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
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
                    ->dateTime('d-m-Y H:i')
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
                TernaryFilter::make('hologram')
                    ->label('Hologram ordered')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->has('hologramOrder'),
                        false: fn (Builder $query): Builder => $query->doesntHave('hologramOrder'),
                    ),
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
