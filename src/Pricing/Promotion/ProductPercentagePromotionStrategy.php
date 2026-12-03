<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\Money;

/**
 * Percentage off the selected products only (e.g. TSHIRT20).
 */
final class ProductPercentagePromotionStrategy extends ProductLinesPromotionStrategy
{
    protected function type(): string
    {
        return 'product_percentage';
    }

    protected function discountAmount(Promotion $promotion, Money $eligibleSubtotal): Money
    {
        return $eligibleSubtotal->percentage($promotion->value);
    }
}
