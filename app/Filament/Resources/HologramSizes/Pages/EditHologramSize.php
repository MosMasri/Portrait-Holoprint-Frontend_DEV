<?php

namespace App\Filament\Resources\HologramSizes\Pages;

use App\Filament\Resources\HologramSizes\HologramSizeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHologramSize extends EditRecord
{
    protected static string $resource = HologramSizeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
