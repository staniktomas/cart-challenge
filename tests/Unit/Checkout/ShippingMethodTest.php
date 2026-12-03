<?php

declare(strict_types=1);

namespace App\Tests\Unit\Checkout;

use App\Checkout\ShippingMethod;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ShippingMethod::class)]
final class ShippingMethodTest extends TestCase
{
    /** @return iterable<string, array{int, ?int, int, int}> */
    public static function thresholds(): iterable
    {
        yield 'courier below threshold' => [499, 10000, 9999, 499];
        yield 'courier at threshold' => [499, 10000, 10000, 0];
        yield 'courier above threshold' => [499, 10000, 10001, 0];
        yield 'pickup below threshold' => [199, 5000, 4999, 199];
        yield 'pickup at threshold' => [199, 5000, 5000, 0];
        yield 'express is never free' => [999, null, PHP_INT_MAX, 999];
        yield 'express on zero subtotal' => [999, null, 0, 999];
        yield 'free from zero is always free' => [499, 0, 0, 0];
        yield 'zero net price stays zero' => [0, 10000, 1, 0];
    }

    #[Test]
    #[DataProvider('thresholds')]
    public function shippingIsFreeFromInclusiveThreshold(int $net, ?int $freeFrom, int $subtotal, int $expected): void
    {
        $method = new ShippingMethod(
            'METHOD',
            Money::cents($net),
            new VatRate(20),
            $freeFrom === null ? null : Money::cents($freeFrom),
        );

        self::assertSame($expected, $method->netPriceFor(Money::cents($subtotal))->cents);
    }

    #[Test]
    public function itExposesItsConfiguration(): void
    {
        $method = new ShippingMethod('COURIER', Money::cents(499), new VatRate(20), Money::cents(10000));

        self::assertSame('COURIER', $method->code);
        self::assertSame(499, $method->netPrice->cents);
        self::assertSame(20, $method->vatRate->percent);
        self::assertSame(10000, $method->freeFrom?->cents);
    }

    #[Test]
    public function itRejectsBlankCode(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('shippingMethod must be a non-empty string.');

        new ShippingMethod('', Money::cents(499), new VatRate(20), null);
    }
}
