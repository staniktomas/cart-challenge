<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

/**
 * Percentage off the selected products only (e.g. TSHIRT20).
 */
final class ProductPercentagePromotionStrategy extends PercentagePromotionStrategy
{
    protected function type(): string
    {
        return 'product_percentage';
    }
}
