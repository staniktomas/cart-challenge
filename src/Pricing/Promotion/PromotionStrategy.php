<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Pricing\PricedLines;

interface PromotionStrategy
{
    public function supports(Promotion $promotion): bool;

    public function isEligible(Promotion $promotion, PricedLines $lines): bool;

    /**
     * @throws PromotionException when the promotion is unsupported or not eligible
     */
    public function calculateDiscount(Promotion $promotion, PricedLines $lines): Discount;
}
