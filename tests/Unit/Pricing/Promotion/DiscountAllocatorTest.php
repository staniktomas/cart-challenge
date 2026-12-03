<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\PricedLines;
use App\Pricing\Promotion\Discount;
use App\Pricing\Promotion\DiscountAllocator;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(DiscountAllocator::class)]
#[CoversClass(Discount::class)]
final class DiscountAllocatorTest extends TestCase
{
    /** @return iterable<string, array{int, list<int>, list<int>}> */
    public static function allocations(): iterable
    {
        yield 'single line gets everything' => [880, [4398], [880]];
        yield 'zero total' => [0, [4398, 2500], [0, 0]];
        yield 'proportional exact split' => [800, [5000, 3000], [500, 300]];
        yield 'save10 on worked example' => [690, [4398, 2500], [440, 250]];
        yield 'book500 on paperback and hardcover' => [500, [2500, 3500], [208, 292]];
        yield 'equal ties go by line order' => [100, [100, 100, 100], [34, 33, 33]];
        yield 'two cents over three lines' => [2, [100, 100, 100], [1, 1, 0]];
        yield 'total equals subtotal' => [6898, [4398, 2500], [4398, 2500]];
        yield 'zero-weight line gets nothing' => [50, [0, 100], [0, 50]];
        yield 'all lines zero weight' => [0, [0, 0], [0, 0]];
    }

    /**
     * @param list<int> $weights
     * @param list<int> $expected
     */
    #[Test]
    #[DataProvider('allocations')]
    public function itAllocatesProportionallyAndDeterministically(int $total, array $weights, array $expected): void
    {
        $lines = PricedLines::of(...array_map(static fn (int $weight) => Fixtures::line('P', $weight), $weights));

        $discount = new DiscountAllocator()->allocate(Money::cents($total), $lines);

        self::assertSame($expected, array_map(
            static fn (int $index): int => $discount->forLine($index)->cents,
            array_keys($weights),
        ));
        self::assertSame($total, $discount->total()->cents);
    }

    #[Test]
    public function itKeepsTheLineIndexOfFilteredLines(): void
    {
        $books = Fixtures::tshirtAndBookLines()->filter(static fn ($line): bool => $line->productId === 'BOOK');

        $discount = new DiscountAllocator()->allocate(Money::cents(500), $books);

        self::assertSame(0, $discount->forLine(0)->cents);
        self::assertSame(500, $discount->forLine(1)->cents);
    }

    #[Test]
    public function itRejectsDiscountAboveTheSubtotal(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Discount 8001 exceeds the discounted lines subtotal 8000.');

        new DiscountAllocator()->allocate(Money::cents(8001), Fixtures::tshirtAndBookLines());
    }

    #[Test]
    public function itRejectsAllocationThatWouldOverflow(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Money amount overflow.');

        $huge = intdiv(PHP_INT_MAX, 2);
        new DiscountAllocator()->allocate(
            Money::cents(4),
            PricedLines::of(Fixtures::line('A', $huge), Fixtures::line('B', 1)),
        );
    }

    #[Test]
    public function noDiscountIsZeroForEveryLine(): void
    {
        $none = Discount::none();

        self::assertTrue($none->total()->isZero());
        self::assertTrue($none->forLine(7)->isZero());
    }
}
