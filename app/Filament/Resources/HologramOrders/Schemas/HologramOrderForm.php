<?php

namespace App\Filament\Resources\HologramOrders\Schemas;

use App\Enums\OrderStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HologramOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Status')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->options(OrderStatus::class)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->rows(5),
                    ]),
                Section::make('Delivery details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('phone')
                            ->tel()
                            ->required()
                            ->maxLength(30),
                        TextInput::make('address_line')
                            ->label('Street and house number')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->required()
                            ->maxLength(20),
                        TextInput::make('city')
                            ->required()
                            ->maxLength(255),
                    ]),
            ]);
    }
}
