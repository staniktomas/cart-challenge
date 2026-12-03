<?php

declare(strict_types=1);

namespace App\Checkout;

interface PaymentMethodRepository
{
    /**
     * @throws CheckoutOptionNotFound
     */
    public function get(string $code): PaymentMethod;
}
