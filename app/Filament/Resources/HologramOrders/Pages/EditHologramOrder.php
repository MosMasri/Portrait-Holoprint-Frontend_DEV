<?php

namespace App\Filament\Resources\HologramOrders\Pages;

use App\Filament\Resources\HologramOrders\HologramOrderResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHologramOrder extends EditRecord
{
    protected static string $resource = HologramOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
