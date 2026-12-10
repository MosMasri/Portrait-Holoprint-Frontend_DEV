<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->copyable()
                            ->url(fn (string $state): string => 'mailto:'.$state),
                        TextEntry::make('phone')
                            ->copyable()
                            ->placeholder('Not provided yet'),
                        TextEntry::make('full_address')
                            ->label('Address')
                            ->state(fn (Customer $record): ?string => $record->full_address)
                            ->copyable()
                            ->placeholder('Not provided yet'),
                        TextEntry::make('created_at')
                            ->label('Customer since')
                            ->dateTime('d-m-Y'),
                    ]),
            ]);
    }
}
