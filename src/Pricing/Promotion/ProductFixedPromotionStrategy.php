<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\Money;

/**
 * Fixed amount off the selected products, capped at their subtotal (e.g. BOOK500).
 */
final class ProductFixedPromotionStrategy extends ProductLinesPromotionStrategy
{
    protected function type(): string
    {
        return 'product_fixed';
    }

    protected function discountAmount(Promotion $promotion, Money $eligibleSubtotal): Money
    {
        return Money::cents($promotion->value)->min($eligibleSubtotal);
    }
}
