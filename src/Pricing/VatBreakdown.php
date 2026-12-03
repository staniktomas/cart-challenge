<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Shared\Money;
use App\Shared\VatRate;

/**
 * VAT totals per rate; each added amount is already rounded per line or charge.
 */
final readonly class VatBreakdown
{
    /** @param array<int, Money> $amounts VAT rate => VAT amount, sorted by rate */
    public function __construct(private array $amounts = [])
    {
    }

    public function add(VatRate $rate, Money $vat): self
    {
        $amounts = $this->amounts;
        $amounts[$rate->percent] = ($amounts[$rate->percent] ?? Money::zero())->add($vat);
        ksort($amounts);

        return new self($amounts);
    }

    public function total(): Money
    {
        return array_reduce($this->amounts, static fn (Money $sum, Money $vat): Money => $sum->add($vat), Money::zero());
    }

    /** @return array<int, int> */
    public function toArray(): array
    {
        return array_map(static fn (Money $vat): int => $vat->cents, $this->amounts);
    }
}
