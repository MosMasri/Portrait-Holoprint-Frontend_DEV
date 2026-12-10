<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'email', 'phone', 'address_line', 'postal_code', 'city'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * Find the customer by email address, or create one, and keep the name up to date.
     */
    public static function findOrCreateByEmail(string $email, string $name): self
    {
        return self::query()->updateOrCreate(
            ['email' => mb_strtolower(trim($email))],
            ['name' => $name],
        );
    }

    /**
     * The full address on one line, or null when the customer has not given one yet.
     *
     * @return Attribute<?string, never>
     */
    protected function fullAddress(): Attribute
    {
        return Attribute::get(fn (): ?string => filled($this->address_line)
            ? $this->address_line.', '.$this->postal_code.' '.$this->city
            : null);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<HologramOrder, $this>
     */
    public function hologramOrders(): HasMany
    {
        return $this->hasMany(HologramOrder::class);
    }
}
