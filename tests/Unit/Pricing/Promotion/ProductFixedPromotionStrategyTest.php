<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\PricedLines;
use App\Pricing\Promotion\ProductFixedPromotionStrategy;
use App\Pricing\Promotion\ProductLinesPromotionStrategy;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProductFixedPromotionStrategy::class)]
#[CoversClass(ProductLinesPromotionStrategy::class)]
#[CoversClass(PromotionException::class)]
final class ProductFixedPromotionStrategyTest extends TestCase
{
    private ProductFixedPromotionStrategy $strategy;
    private Promotion $book500;

    protected function setUp(): void
    {
        $this->strategy = new ProductFixedPromotionStrategy();
        $this->book500 = new Promotion('BOOK500', 'product_fixed', 500, ['BOOK']);
    }

    #[Test]
    public function itSupportsOnlyProductFixedPromotions(): void
    {
        self::assertTrue($this->strategy->supports($this->book500));
        self::assertFalse($this->strategy->supports(new Promotion('SAVE10', 'percentage', 10, null)));
    }

    /** @return iterable<string, array{int, int}> */
    public static function bookSubtotals(): iterable
    {
        yield 'capped at subtotal below value' => [300, 300];
        yield 'subtotal equal to value' => [500, 500];
        yield 'subtotal above value' => [3000, 500];
    }

    #[Test]
    #[DataProvider('bookSubtotals')]
    public function theDiscountNeverExceedsTheEligibleSubtotal(int $bookSubtotal, int $expected): void
    {
        $lines = PricedLines::of(Fixtures::line('TSHIRT', 5000), Fixtures::line('BOOK', $bookSubtotal, 1, 10));

        $discount = $this->strategy->calculateDiscount($this->book500, $lines);

        self::assertSame($expected, $discount->total()->cents);
        self::assertSame(0, $discount->forLine(0)->cents);
        self::assertSame($expected, $discount->forLine(1)->cents);
    }

    #[Test]
    public function itSplitsTheFixedDiscountProportionally(): void
    {
        $lines = PricedLines::of(Fixtures::line('BOOK', 2500, 1, 10), Fixtures::line('BOOK', 3500, 1, 10));

        $discount = $this->strategy->calculateDiscount($this->book500, $lines);

        self::assertSame(208, $discount->forLine(0)->cents);
        self::assertSame(292, $discount->forLine(1)->cents);
    }

    #[Test]
    public function aZeroPricedEligibleLineGetsNoDiscount(): void
    {
        $lines = PricedLines::of(Fixtures::line('BOOK', 0, 1, 10));

        self::assertTrue($this->strategy->isEligible($this->book500, $lines));
        self::assertTrue($this->strategy->calculateDiscount($this->book500, $lines)->total()->isZero());
    }

    #[Test]
    public function anyPositiveFixedAmountIsValid(): void
    {
        $this->expectNotToPerformAssertions();

        $this->strategy->assertValid($this->book500);
        $this->strategy->assertValid(new Promotion('HUGE', 'product_fixed', PHP_INT_MAX, ['BOOK']));
    }

    #[Test]
    public function aCartWithoutBooksIsNotEligible(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "BOOK500" does not apply to any product in the cart.');

        $this->strategy->calculateDiscount($this->book500, PricedLines::of(Fixtures::line('TSHIRT', 5000)));
    }
}
