<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Pricing\PricedLines;

interface PromotionStrategy
{
    public function supports(Promotion $promotion): bool;

    /**
     * Checks that the promotion's value makes sense for this type, so bad configuration fails on load.
     *
     * @throws \App\Shared\InvalidArgument
     */
    public function assertValid(Promotion $promotion): void;

    public function isEligible(Promotion $promotion, PricedLines $lines): bool;

    /**
     * @throws PromotionException when the promotion is unsupported or not eligible
     */
    public function calculateDiscount(Promotion $promotion, PricedLines $lines): Discount;
}
