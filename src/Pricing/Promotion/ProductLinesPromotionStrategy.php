<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Pricing\PricedLine;
use App\Pricing\PricedLines;
use App\Shared\Money;

/**
 * Template for promotions that discount the product lines the promotion targets:
 * subclasses only decide the promotion type and the discount amount.
 */
abstract class ProductLinesPromotionStrategy implements PromotionStrategy
{
    public function __construct(private readonly DiscountAllocator $allocator = new DiscountAllocator())
    {
    }

    abstract protected function type(): string;

    abstract protected function discountAmount(Promotion $promotion, Money $eligibleSubtotal): Money;

    final public function supports(Promotion $promotion): bool
    {
        return $promotion->type === $this->type();
    }

    public function assertValid(Promotion $promotion): void
    {
        // Any positive value is valid unless a strategy narrows it down.
    }

    final public function isEligible(Promotion $promotion, PricedLines $lines): bool
    {
        return !$this->eligibleLines($promotion, $lines)->isEmpty();
    }

    final public function calculateDiscount(Promotion $promotion, PricedLines $lines): Discount
    {
        if (!$this->supports($promotion)) {
            throw PromotionException::unsupportedType($promotion);
        }

        $eligible = $this->eligibleLines($promotion, $lines);
        if ($eligible->isEmpty()) {
            throw PromotionException::notApplicable($promotion);
        }

        return $this->allocator->allocate($this->discountAmount($promotion, $eligible->netSubtotal()), $eligible);
    }

    private function eligibleLines(Promotion $promotion, PricedLines $lines): PricedLines
    {
        return $lines->filter(static fn (PricedLine $line): bool => $promotion->appliesToProduct($line->productId));
    }
}
