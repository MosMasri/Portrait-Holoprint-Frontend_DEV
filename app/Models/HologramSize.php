<?php

namespace App\Models;

use Database\Factories\HologramSizeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['width_cm', 'height_cm', 'price_in_cents', 'sort_order', 'is_available'])]
class HologramSize extends Model
{
    /** @use HasFactory<HologramSizeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width_cm' => 'integer',
            'height_cm' => 'integer',
            'price_in_cents' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    /**
     * Sizes customers can choose, in the order set in the admin panel.
     *
     * @param  Builder<HologramSize>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_available', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The size as customers see it, for example "20 × 35 cm".
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => $this->width_cm.' × '.$this->height_cm.' cm');
    }

    public function formattedPrice(): string
    {
        return '€'.number_format($this->price_in_cents / 100, 0, ',', '.');
    }

    /**
     * @return HasMany<HologramOrder, $this>
     */
    public function hologramOrders(): HasMany
    {
        return $this->hasMany(HologramOrder::class);
    }
}
