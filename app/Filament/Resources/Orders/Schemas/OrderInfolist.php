<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\HologramOrders\HologramOrderResource;
use App\Models\Order;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->url(fn (Order $record): ?string => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                            ->color('primary'),
                        TextEntry::make('email')
                            ->copyable(),
                    ]),
                Section::make('Order')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('amount_in_cents')
                            ->label('Amount')
                            ->money('EUR', divideBy: 100),
                        TextEntry::make('created_at')
                            ->label('Ordered at')
                            ->dateTime('d-m-Y H:i'),
                        TextEntry::make('paid_at')
                            ->label('Paid at')
                            ->dateTime('d-m-Y H:i')
                            ->placeholder('Not paid yet'),
                        TextEntry::make('payment_method')
                            ->label('Paid with')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                    ]),
                Section::make('Hologram')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(fn (Order $record): bool => $record->hologramOrder !== null)
                    ->schema([
                        TextEntry::make('hologramOrder.size_name')
                            ->label('Size')
                            ->badge()
                            ->color('warning')
                            ->url(fn (Order $record): ?string => $record->hologramOrder ? HologramOrderResource::getUrl('view', ['record' => $record->hologramOrder]) : null),
                        TextEntry::make('hologramOrder.price_in_cents')
                            ->label('Price')
                            ->money('EUR', divideBy: 100),
                        TextEntry::make('hologramOrder.status')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('hologramOrder.paid_at')
                            ->label('Paid at')
                            ->dateTime('d-m-Y H:i'),
                    ]),
                Section::make('Portrait photos')
                    ->columnSpanFull()
                    ->schema([
                        ImageEntry::make('photo_paths')
                            ->hiddenLabel()
                            ->disk('local')
                            ->visibility('private')
                            ->imageHeight(260),
                    ]),
                Section::make('Admin notes')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('admin_notes')
                            ->hiddenLabel()
                            ->placeholder('No notes yet'),
                    ]),
            ]);
    }
}
