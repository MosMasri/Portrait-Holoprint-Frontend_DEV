<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('phone')
                    ->tel()
                    ->maxLength(30),
                TextInput::make('address_line')
                    ->label('Street and house number')
                    ->maxLength(255),
                TextInput::make('postal_code')
                    ->maxLength(20),
                TextInput::make('city')
                    ->maxLength(255),
            ]);
    }
}
