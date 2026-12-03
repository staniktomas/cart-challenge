<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\InvalidArgument;
use App\Shared\Money;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Money::class)]
#[CoversClass(InvalidArgument::class)]
final class MoneyTest extends TestCase
{
    #[Test]
    public function itHoldsCents(): void
    {
        self::assertSame(1299, Money::cents(1299)->cents);
        self::assertSame(0, Money::zero()->cents);
    }

    #[Test]
    public function itRejectsNegativeAmounts(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Money amount cannot be negative, got -1.');

        Money::cents(-1);
    }

    #[Test]
    public function itAddsAndSubtracts(): void
    {
        self::assertSame(350, Money::cents(100)->add(Money::cents(250))->cents);
        self::assertSame(150, Money::cents(250)->subtract(Money::cents(100))->cents);
        self::assertSame(0, Money::cents(250)->subtract(Money::cents(250))->cents);
    }

    #[Test]
    public function subtractionCannotGoBelowZero(): void
    {
        $this->expectException(InvalidArgument::class);

        Money::cents(100)->subtract(Money::cents(101));
    }

    #[Test]
    public function additionCannotOverflow(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Money amount overflow.');

        Money::cents(PHP_INT_MAX)->add(Money::cents(1));
    }

    #[Test]
    public function itMultipliesByQuantity(): void
    {
        self::assertSame(4398, Money::cents(2199)->multiply(2)->cents);
        self::assertSame(0, Money::cents(2199)->multiply(0)->cents);
        self::assertSame(PHP_INT_MAX, Money::cents(PHP_INT_MAX)->multiply(1)->cents);
    }

    #[Test]
    public function multiplicationCannotOverflow(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Money amount overflow.');

        Money::cents(intdiv(PHP_INT_MAX, 2) + 1)->multiply(2);
    }

    #[Test]
    public function multiplicationByNegativeFactorIsRejected(): void
    {
        $this->expectException(InvalidArgument::class);

        Money::cents(100)->multiply(-1);
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function percentages(): iterable
    {
        yield 'exact' => [8000, 10, 800];
        yield 'half rounds up' => [5, 10, 1];
        yield 'below half rounds down' => [49, 1, 0];
        yield 'worked example discount 879.6' => [4398, 20, 880];
        yield 'worked example vat 703.6' => [3518, 20, 704];
        yield 'shipping vat 99.8' => [499, 20, 100];
        yield 'zero amount' => [0, 20, 0];
        yield 'zero percent' => [4398, 0, 0];
        yield 'hundred percent' => [4398, 100, 4398];
    }

    #[Test]
    #[DataProvider('percentages')]
    public function itCalculatesPercentageRoundingHalfUp(int $cents, int $percent, int $expected): void
    {
        self::assertSame($expected, Money::cents($cents)->percentage($percent)->cents);
    }

    #[Test]
    #[DataProvider('invalidPercentages')]
    public function itRejectsPercentageOutOfRange(int $percent): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage("Percentage must be between 0 and 100, got {$percent}.");

        Money::cents(100)->percentage($percent);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidPercentages(): iterable
    {
        yield 'negative' => [-1];
        yield 'above hundred' => [101];
    }

    #[Test]
    public function percentageCannotOverflow(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Money amount overflow.');

        Money::cents(PHP_INT_MAX)->percentage(2);
    }

    #[Test]
    public function itComparesAmounts(): void
    {
        $small = Money::cents(9999);
        $threshold = Money::cents(10000);

        self::assertFalse($small->isGreaterThanOrEqual($threshold));
        self::assertTrue($threshold->isGreaterThanOrEqual($threshold));
        self::assertTrue(Money::cents(10001)->isGreaterThanOrEqual($threshold));
        self::assertSame(9999, $small->min($threshold)->cents);
        self::assertSame(9999, $threshold->min($small)->cents);
        self::assertTrue(Money::zero()->isZero());
        self::assertFalse($small->isZero());
        self::assertTrue($small->equals(Money::cents(9999)));
        self::assertFalse($small->equals($threshold));
    }
}
