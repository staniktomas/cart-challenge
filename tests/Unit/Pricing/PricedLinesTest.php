<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\PricedLine;
use App\Pricing\PricedLines;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PricedLine::class)]
#[CoversClass(PricedLines::class)]
final class PricedLinesTest extends TestCase
{
    #[Test]
    public function aLineMultipliesUnitPriceByQuantity(): void
    {
        $line = new PricedLine('TSHIRT', 'TSHIRT-BLACK-XL', 2, Money::cents(2199), new VatRate(20));

        self::assertSame('TSHIRT', $line->productId);
        self::assertSame('TSHIRT-BLACK-XL', $line->variationId);
        self::assertSame(2, $line->quantity);
        self::assertSame(2199, $line->unitNetPrice->cents);
        self::assertSame(20, $line->vatRate->percent);
        self::assertSame(4398, $line->netSubtotal()->cents);
    }

    #[Test]
    public function aLineSubtotalCannotOverflow(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Money amount overflow.');

        new PricedLine('P', 'V', 3, Money::cents(intdiv(PHP_INT_MAX, 2)), new VatRate(20));
    }

    #[Test]
    public function itSumsAndFiltersLinesPreservingTheirIndex(): void
    {
        $lines = Fixtures::tshirtAndBookLines();

        self::assertSame(8000, $lines->netSubtotal()->cents);
        self::assertCount(2, $lines);
        self::assertFalse($lines->isEmpty());

        $books = $lines->filter(static fn (PricedLine $line): bool => $line->productId === 'BOOK');

        self::assertSame([1], array_keys(iterator_to_array($books)));
        self::assertSame(3000, $books->netSubtotal()->cents);
    }

    #[Test]
    public function anEmptyCollectionHasZeroSubtotal(): void
    {
        $lines = PricedLines::of();

        self::assertTrue($lines->isEmpty());
        self::assertCount(0, $lines);
        self::assertTrue($lines->netSubtotal()->isZero());
    }
}
