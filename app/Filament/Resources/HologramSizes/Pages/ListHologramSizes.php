<?php

namespace App\Filament\Resources\HologramSizes\Pages;

use App\Filament\Resources\HologramSizes\HologramSizeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHologramSizes extends ListRecords
{
    protected static string $resource = HologramSizeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
