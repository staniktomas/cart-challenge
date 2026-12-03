<?php

declare(strict_types=1);

namespace App\Checkout;

use App\Shared\DomainError;

final class CheckoutOptionNotFound extends DomainError
{
    public static function shippingMethod(string $code): self
    {
        return new self("Shipping method \"{$code}\" does not exist.");
    }

    public static function paymentMethod(string $code): self
    {
        return new self("Payment method \"{$code}\" does not exist.");
    }
}
