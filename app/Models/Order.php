<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'photo_paths', 'amount_in_cents', 'status', 'paid_at', 'api_response', 'admin_notes'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * The price of one portrait hologram, in euro cents.
     */
    public const PRICE_IN_CENTS = 35000;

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
        ];
    }
}
