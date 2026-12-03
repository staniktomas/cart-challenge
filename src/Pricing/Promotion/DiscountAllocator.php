<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Pricing\PricedLine;
use App\Pricing\PricedLines;
use App\Shared\InvalidArgument;
use App\Shared\Money;

/**
 * Splits a discount across lines in proportion to their net subtotal (largest remainder method).
 * Leftover cents go to the largest fractional remainders, ties to the earlier line, so the result
 * is deterministic and always adds up to the exact total.
 */
final class DiscountAllocator
{
    public function allocate(Money $total, PricedLines $lines): Discount
    {
        $subtotal = $lines->netSubtotal();
        if (!$subtotal->isGreaterThanOrEqual($total)) {
            throw new InvalidArgument(
                "Discount {$total->cents} exceeds the discounted lines subtotal {$subtotal->cents}.",
            );
        }

        if ($subtotal->isZero()) {
            return Discount::none();
        }

        $weights = array_map(static fn (PricedLine $line): int => $line->netSubtotal()->cents, iterator_to_array($lines));
        $shares = [];
        $remainders = [];

        foreach ($weights as $index => $weight) {
            if ($weight > 0 && $total->cents > intdiv(PHP_INT_MAX, $weight)) {
                throw new InvalidArgument('Money amount overflow.');
            }
            $weighted = $total->cents * $weight;
            $shares[$index] = intdiv($weighted, $subtotal->cents);
            $remainders[$index] = $weighted % $subtotal->cents;
        }

        $order = array_keys($remainders);
        usort($order, static fn (int $a, int $b): int => [$remainders[$b], $a] <=> [$remainders[$a], $b]);

        $leftover = $total->cents - array_sum($shares);
        foreach (array_slice($order, 0, $leftover) as $index) {
            ++$shares[$index];
        }

        return new Discount(array_map(Money::cents(...), $shares));
    }
}
