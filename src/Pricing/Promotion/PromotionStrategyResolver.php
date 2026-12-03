<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

final readonly class PromotionStrategyResolver
{
    /** @var list<PromotionStrategy> */
    private array $strategies;

    /** @param iterable<PromotionStrategy> $strategies Checked in order; the first supporting strategy wins */
    public function __construct(iterable $strategies)
    {
        $list = [];
        foreach ($strategies as $strategy) {
            $list[] = $strategy;
        }
        $this->strategies = $list;
    }

    public function resolve(Promotion $promotion): PromotionStrategy
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($promotion)) {
                return $strategy;
            }
        }

        throw PromotionException::unsupportedType($promotion);
    }
}
