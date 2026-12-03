<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\PricedLines;
use App\Pricing\Promotion\OrderPercentagePromotionStrategy;
use App\Pricing\Promotion\PercentagePromotionStrategy;
use App\Pricing\Promotion\ProductLinesPromotionStrategy;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Shared\InvalidArgument;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(OrderPercentagePromotionStrategy::class)]
#[CoversClass(ProductLinesPromotionStrategy::class)]
#[CoversClass(PercentagePromotionStrategy::class)]
#[CoversClass(PromotionException::class)]
final class OrderPercentagePromotionStrategyTest extends TestCase
{
    private OrderPercentagePromotionStrategy $strategy;
    private Promotion $save10;

    protected function setUp(): void
    {
        $this->strategy = new OrderPercentagePromotionStrategy();
        $this->save10 = new Promotion('SAVE10', 'percentage', 10, null);
    }

    #[Test]
    public function itSupportsOnlyPercentagePromotions(): void
    {
        self::assertTrue($this->strategy->supports($this->save10));
        self::assertFalse($this->strategy->supports(new Promotion('TSHIRT20', 'product_percentage', 20, ['TSHIRT'])));
    }

    #[Test]
    public function itDiscountsEveryProductLine(): void
    {
        $lines = Fixtures::tshirtAndBookLines();

        self::assertTrue($this->strategy->isEligible($this->save10, $lines));

        $discount = $this->strategy->calculateDiscount($this->save10, $lines);

        self::assertSame(800, $discount->total()->cents);
        self::assertSame(500, $discount->forLine(0)->cents);
        self::assertSame(300, $discount->forLine(1)->cents);
    }

    #[Test]
    public function itRoundsTheTotalHalfUpAndAllocatesItAcrossVatRates(): void
    {
        $lines = PricedLines::of(Fixtures::line('TSHIRT', 2199, 2), Fixtures::line('BOOK', 2500, 1, 10));

        $discount = $this->strategy->calculateDiscount($this->save10, $lines);

        self::assertSame(690, $discount->total()->cents);
        self::assertSame(440, $discount->forLine(0)->cents);
        self::assertSame(250, $discount->forLine(1)->cents);
    }

    #[Test]
    public function aHundredPercentDiscountZeroesEveryLine(): void
    {
        $discount = $this->strategy->calculateDiscount(
            new Promotion('FREE', 'percentage', 100, null),
            Fixtures::tshirtAndBookLines(),
        );

        self::assertSame(5000, $discount->forLine(0)->cents);
        self::assertSame(3000, $discount->forLine(1)->cents);
    }

    #[Test]
    public function itValidatesThePercentage(): void
    {
        $this->strategy->assertValid(new Promotion('FREE', 'percentage', 100, null));

        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Promotion "TOO_MUCH" percentage must be between 1 and 100, got 150.');

        $this->strategy->assertValid(new Promotion('TOO_MUCH', 'percentage', 150, null));
    }

    #[Test]
    public function itRejectsPercentagesAboveHundred(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Percentage must be between 0 and 100, got 150.');

        $this->strategy->calculateDiscount(new Promotion('TOO_MUCH', 'percentage', 150, null), Fixtures::tshirtAndBookLines());
    }

    #[Test]
    public function anEmptyCartIsNotEligible(): void
    {
        self::assertFalse($this->strategy->isEligible($this->save10, PricedLines::of()));

        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "SAVE10" does not apply to any product in the cart.');

        $this->strategy->calculateDiscount($this->save10, PricedLines::of());
    }

    #[Test]
    public function itRefusesToCalculateAnUnsupportedPromotion(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "BOOK500" has unsupported type "product_fixed".');

        $this->strategy->calculateDiscount(new Promotion('BOOK500', 'product_fixed', 500, ['BOOK']), Fixtures::tshirtAndBookLines());
    }
}
