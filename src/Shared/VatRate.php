<?php

declare(strict_types=1);

namespace App\Shared;

final readonly class VatRate
{
    public function __construct(public int $percent)
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgument("VAT rate must be between 0 and 100, got {$percent}.");
        }
    }

    /**
     * VAT on a net amount, rounded half-up to the nearest cent.
     */
    public function vatOn(Money $net): Money
    {
        return $net->percentage($this->percent);
    }
}
