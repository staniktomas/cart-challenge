<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\InvalidArgument;
use App\Shared\Money;

/**
 * Percentage off the eligible lines; the promotion value is the percentage (1-100).
 */
abstract class PercentagePromotionStrategy extends ProductLinesPromotionStrategy
{
    public function assertValid(Promotion $promotion): void
    {
        if ($promotion->value > 100) {
            throw new InvalidArgument(
                "Promotion \"{$promotion->code}\" percentage must be between 1 and 100, got {$promotion->value}.",
            );
        }
    }

    protected function discountAmount(Promotion $promotion, Money $eligibleSubtotal): Money
    {
        return $eligibleSubtotal->percentage($promotion->value);
    }
}
