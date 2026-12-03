<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

/**
 * Percentage off all eligible product lines of the order (e.g. SAVE10).
 */
final class OrderPercentagePromotionStrategy extends PercentagePromotionStrategy
{
    protected function type(): string
    {
        return 'percentage';
    }
}
