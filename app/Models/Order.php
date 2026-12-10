<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'customer_id',
    'name',
    'email',
    'photo_paths',
    'amount_in_cents',
    'status',
    'paid_at',
    'payment_method',
    'api_response',
    'admin_notes',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * The price of one portrait hologram, in euro cents.
     */
    public const PRICE_IN_CENTS = 35000;

    /**
     * Remove the customer's private photos when an order is deleted.
     */
    protected static function booted(): void
    {
        static::deleted(function (Order $order): void {
            $photoPaths = array_filter($order->photo_paths ?? []);

            if ($photoPaths !== []) {
                Storage::disk('local')->delete($photoPaths);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'photo_paths' => 'array',
            'api_response' => 'array',
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'payment_method' => PaymentMethod::class,
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The physical hologram the customer paid for with this order's photos.
     *
     * @return HasOne<HologramOrder, $this>
     */
    public function hologramOrder(): HasOne
    {
        return $this->hasOne(HologramOrder::class)->latestOfMany();
    }

    /**
     * Orders whose payment counts as money received: paid, and not cancelled afterwards.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeCountsAsRevenue(Builder $query): void
    {
        $query->whereNotNull('paid_at')->where('status', '!=', OrderStatus::Cancelled);
    }

    public function hasOrderedHologram(): bool
    {
        return $this->hologramOrder()->exists();
    }
}
