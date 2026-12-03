<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\Money;

/**
 * Percentage off all eligible product lines of the order (e.g. SAVE10).
 */
final class OrderPercentagePromotionStrategy extends ProductLinesPromotionStrategy
{
    protected function type(): string
    {
        return 'percentage';
    }

    protected function discountAmount(Promotion $promotion, Money $eligibleSubtotal): Money
    {
        return $eligibleSubtotal->percentage($promotion->value);
    }
}
