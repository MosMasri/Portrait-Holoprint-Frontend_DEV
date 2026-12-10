<?php

namespace App\Filament\Resources\HologramSizes\Pages;

use App\Filament\Resources\HologramSizes\HologramSizeResource;
use App\Models\HologramSize;
use Filament\Resources\Pages\CreateRecord;

class CreateHologramSize extends CreateRecord
{
    protected static string $resource = HologramSizeResource::class;

    /**
     * New sizes are placed at the end of the list.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sort_order'] = (int) HologramSize::query()->max('sort_order') + 1;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
