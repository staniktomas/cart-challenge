<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\Money;

/**
 * A product discount allocated to cart lines (keyed by line index).
 */
final readonly class Discount
{
    /** @param array<int, Money> $allocations */
    public function __construct(private array $allocations)
    {
    }

    public static function none(): self
    {
        return new self([]);
    }

    public function forLine(int $index): Money
    {
        return $this->allocations[$index] ?? Money::zero();
    }

    public function total(): Money
    {
        return array_reduce($this->allocations, static fn (Money $sum, Money $line): Money => $sum->add($line), Money::zero());
    }
}
