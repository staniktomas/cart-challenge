<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Shared\Money;
use App\Shared\VatRate;

/**
 * A cart item resolved against the catalog: current unit price and VAT rate.
 */
final readonly class PricedLine
{
    private Money $netSubtotal;

    public function __construct(
        public string $productId,
        public string $variationId,
        public int $quantity,
        public Money $unitNetPrice,
        public VatRate $vatRate,
    ) {
        $this->netSubtotal = $unitNetPrice->multiply($quantity);
    }

    public function netSubtotal(): Money
    {
        return $this->netSubtotal;
    }
}
