<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(VatRate::class)]
final class VatRateTest extends TestCase
{
    #[Test]
    public function itCalculatesVatRoundedHalfUp(): void
    {
        self::assertSame(704, new VatRate(20)->vatOn(Money::cents(3518))->cents);
        self::assertSame(250, new VatRate(10)->vatOn(Money::cents(2500))->cents);
        self::assertSame(1, new VatRate(10)->vatOn(Money::cents(5))->cents);
    }

    #[Test]
    public function zeroAndHundredPercentAreValid(): void
    {
        self::assertSame(0, new VatRate(0)->vatOn(Money::cents(2500))->cents);
        self::assertSame(2500, new VatRate(100)->vatOn(Money::cents(2500))->cents);
    }

    #[Test]
    #[DataProvider('invalidRates')]
    public function itRejectsInvalidRates(int $rate): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage("VAT rate must be between 0 and 100, got {$rate}.");

        new VatRate($rate);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidRates(): iterable
    {
        yield 'negative' => [-1];
        yield 'above hundred' => [101];
    }
}
