<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Shared\Money;

/**
 * Priced cart lines keyed by their position in the cart; filtering keeps the original keys,
 * so discounts calculated on a subset can be mapped back to the cart lines.
 *
 * @implements \IteratorAggregate<int, PricedLine>
 */
final readonly class PricedLines implements \IteratorAggregate, \Countable
{
    /** @param array<int, PricedLine> $lines */
    private function __construct(private array $lines)
    {
    }

    public static function of(PricedLine ...$lines): self
    {
        return new self(array_values($lines));
    }

    /** @param callable(PricedLine): bool $predicate */
    public function filter(callable $predicate): self
    {
        return new self(array_filter($this->lines, $predicate));
    }

    public function netSubtotal(): Money
    {
        return array_reduce(
            $this->lines,
            static fn (Money $sum, PricedLine $line): Money => $sum->add($line->netSubtotal()),
            Money::zero(),
        );
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function count(): int
    {
        return count($this->lines);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->lines);
    }
}
