<?php

namespace App\Filament\Resources\HologramSizes;

use App\Filament\Resources\HologramSizes\Pages\CreateHologramSize;
use App\Filament\Resources\HologramSizes\Pages\EditHologramSize;
use App\Filament\Resources\HologramSizes\Pages\ListHologramSizes;
use App\Filament\Resources\HologramSizes\Schemas\HologramSizeForm;
use App\Filament\Resources\HologramSizes\Tables\HologramSizesTable;
use App\Models\HologramSize;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HologramSizeResource extends Resource
{
    protected static ?string $model = HologramSize::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static ?string $navigationLabel = 'Hologram sizes';

    protected static ?string $modelLabel = 'hologram size';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return HologramSizeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HologramSizesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHologramSizes::route('/'),
            'create' => CreateHologramSize::route('/create'),
            'edit' => EditHologramSize::route('/{record}/edit'),
        ];
    }
}
