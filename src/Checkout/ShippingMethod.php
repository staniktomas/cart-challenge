<?php

declare(strict_types=1);

namespace App\Checkout;

use App\Shared\Guard;
use App\Shared\Money;
use App\Shared\VatRate;

final readonly class ShippingMethod
{
    /**
     * @param Money|null $freeFrom Minimum discounted net product subtotal for free shipping; null = never free
     */
    public function __construct(
        public string $code,
        public Money $netPrice,
        public VatRate $vatRate,
        public ?Money $freeFrom,
    ) {
        Guard::identifier($code, 'shippingMethod');
    }

    public function netPriceFor(Money $discountedProductsNetSubtotal): Money
    {
        if ($this->freeFrom !== null && $discountedProductsNetSubtotal->isGreaterThanOrEqual($this->freeFrom)) {
            return Money::zero();
        }

        return $this->netPrice;
    }
}
