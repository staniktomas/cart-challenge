<?php

declare(strict_types=1);

namespace App\Checkout;

interface ShippingMethodRepository
{
    /**
     * @throws CheckoutOptionNotFound
     */
    public function get(string $code): ShippingMethod;
}
