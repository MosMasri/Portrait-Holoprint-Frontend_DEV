<?php

namespace App\Filament\Resources\HologramOrders\Pages;

use App\Filament\Resources\HologramOrders\HologramOrderResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHologramOrder extends ViewRecord
{
    protected static string $resource = HologramOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
