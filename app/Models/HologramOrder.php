<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Database\Factories\HologramOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A physical hologram a customer has paid for, based on the photos of a portrait order.
 */
#[Fillable([
    'order_id',
    'customer_id',
    'hologram_size_id',
    'size_name',
    'price_in_cents',
    'name',
    'email',
    'phone',
    'address_line',
    'postal_code',
    'city',
    'status',
    'payment_method',
    'paid_at',
    'admin_notes',
])]
class HologramOrder extends Model
{
    /** @use HasFactory<HologramOrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_in_cents' => 'integer',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<HologramSize, $this>
     */
    public function hologramSize(): BelongsTo
    {
        return $this->belongsTo(HologramSize::class);
    }

    /**
     * Hologram orders whose payment counts as money received: paid, and not cancelled afterwards.
     *
     * @param  Builder<HologramOrder>  $query
     */
    public function scopeCountsAsRevenue(Builder $query): void
    {
        $query->whereNotNull('paid_at')->where('status', '!=', OrderStatus::Cancelled);
    }

    /**
     * The delivery address on one line.
     *
     * @return Attribute<string, never>
     */
    protected function fullAddress(): Attribute
    {
        return Attribute::get(fn (): string => $this->address_line.', '.$this->postal_code.' '.$this->city);
    }

    /**
     * The price as customers see it, for example "€3.800".
     */
    public function formattedPrice(): string
    {
        return '€'.number_format($this->price_in_cents / 100, 0, ',', '.');
    }
}
