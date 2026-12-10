<?php

namespace App\Filament\Resources\HologramSizes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HologramSizeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('width_cm')
                    ->label('Width')
                    ->suffix('cm')
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->maxValue(500),
                TextInput::make('height_cm')
                    ->label('Height')
                    ->suffix('cm')
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->maxValue(500),
                TextInput::make('price_in_cents')
                    ->label('Price')
                    ->prefix('€')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(1000000)
                    ->step(0.01)
                    ->formatStateUsing(fn (?int $state): ?string => $state === null ? null : number_format($state / 100, 2, '.', ''))
                    ->dehydrateStateUsing(fn (string|int|float $state): int => (int) round(((float) $state) * 100)),
                Toggle::make('is_available')
                    ->label('Customers can choose this size')
                    ->default(true)
                    ->columnSpanFull(),
            ]);
    }
}
