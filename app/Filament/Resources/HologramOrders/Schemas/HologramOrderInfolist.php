<?php

namespace App\Filament\Resources\HologramOrders\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\HologramOrder;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HologramOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hologram')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('size_name')
                            ->label('Size')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('price_in_cents')
                            ->label('Price')
                            ->money('EUR', divideBy: 100),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('payment_method')
                            ->label('Paid with')
                            ->badge()
                            ->color('gray')
                            ->placeholder('—'),
                        TextEntry::make('paid_at')
                            ->label('Paid at')
                            ->dateTime('d-m-Y H:i')
                            ->placeholder('Not paid yet'),
                        TextEntry::make('order_id')
                            ->label('Portrait order')
                            ->formatStateUsing(fn (int $state): string => '#'.$state)
                            ->url(fn (HologramOrder $record): ?string => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null)
                            ->color('primary')
                            ->placeholder('Deleted'),
                    ]),
                Section::make('Customer and delivery')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->url(fn (HologramOrder $record): ?string => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                            ->color('primary'),
                        TextEntry::make('email')
                            ->copyable()
                            ->url(fn (string $state): string => 'mailto:'.$state),
                        TextEntry::make('phone')
                            ->copyable()
                            ->url(fn (HologramOrder $record): string => 'tel:'.preg_replace('/[^0-9+]/', '', $record->phone)),
                        TextEntry::make('full_address')
                            ->label('Delivery address')
                            ->state(fn (HologramOrder $record): string => $record->full_address)
                            ->copyable(),
                    ]),
                Section::make('Portrait photos')
                    ->columnSpanFull()
                    ->visible(fn (HologramOrder $record): bool => filled($record->order?->photo_paths))
                    ->schema([
                        ImageEntry::make('order.photo_paths')
                            ->hiddenLabel()
                            ->disk('local')
                            ->visibility('private')
                            ->imageHeight(220),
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
