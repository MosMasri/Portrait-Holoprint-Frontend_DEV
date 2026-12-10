<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Ideal = 'ideal';
    case PayPal = 'paypal';
    case CreditCard = 'creditcard';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ideal => 'iDEAL',
            self::PayPal => 'PayPal',
            self::CreditCard => 'Credit card',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Ideal => 'Pay directly from your Dutch bank account',
            self::PayPal => 'Pay with your PayPal account',
            self::CreditCard => 'Visa, Mastercard or American Express',
        };
    }
}
