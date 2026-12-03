<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\PricedLines;
use App\Pricing\Promotion\PercentagePromotionStrategy;
use App\Shared\InvalidArgument;
use App\Pricing\Promotion\ProductLinesPromotionStrategy;
use App\Pricing\Promotion\ProductPercentagePromotionStrategy;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProductPercentagePromotionStrategy::class)]
#[CoversClass(ProductLinesPromotionStrategy::class)]
#[CoversClass(PercentagePromotionStrategy::class)]
#[CoversClass(PromotionException::class)]
final class ProductPercentagePromotionStrategyTest extends TestCase
{
    private ProductPercentagePromotionStrategy $strategy;
    private Promotion $tshirt20;

    protected function setUp(): void
    {
        $this->strategy = new ProductPercentagePromotionStrategy();
        $this->tshirt20 = new Promotion('TSHIRT20', 'product_percentage', 20, ['TSHIRT']);
    }

    #[Test]
    public function itSupportsOnlyProductPercentagePromotions(): void
    {
        self::assertTrue($this->strategy->supports($this->tshirt20));
        self::assertFalse($this->strategy->supports(new Promotion('SAVE10', 'percentage', 10, null)));
    }

    #[Test]
    public function itDiscountsOnlySelectedProducts(): void
    {
        $discount = $this->strategy->calculateDiscount($this->tshirt20, Fixtures::tshirtAndBookLines());

        self::assertSame(1000, $discount->total()->cents);
        self::assertSame(1000, $discount->forLine(0)->cents);
        self::assertSame(0, $discount->forLine(1)->cents);
    }

    #[Test]
    public function itMatchesTheWorkedExample(): void
    {
        $lines = PricedLines::of(Fixtures::line('TSHIRT', 2199, 2), Fixtures::line('BOOK', 2500, 1, 10));

        self::assertSame(880, $this->strategy->calculateDiscount($this->tshirt20, $lines)->forLine(0)->cents);
    }

    #[Test]
    public function itSplitsTheDiscountAcrossSeveralVariations(): void
    {
        $lines = PricedLines::of(
            Fixtures::line('TSHIRT', 1999, 1),
            Fixtures::line('BOOK', 2500, 1, 10),
            Fixtures::line('TSHIRT', 2199, 1),
        );

        $discount = $this->strategy->calculateDiscount($this->tshirt20, $lines);

        // 20 % of 4198 = 839.6 -> 840, split 1999:2199 -> 399.99 / 440.01 -> 400 / 440
        self::assertSame(840, $discount->total()->cents);
        self::assertSame(400, $discount->forLine(0)->cents);
        self::assertSame(0, $discount->forLine(1)->cents);
        self::assertSame(440, $discount->forLine(2)->cents);
    }

    #[Test]
    public function itRoundsOnceOnTheEligibleTotalNotPerLine(): void
    {
        $lines = PricedLines::of(Fixtures::line('TSHIRT', 3), Fixtures::line('TSHIRT', 3));

        $discount = $this->strategy->calculateDiscount($this->tshirt20, $lines);

        // 20 % of 6 = 1.2 -> 1; rounding each line (0.6 -> 1) would give 2.
        self::assertSame(1, $discount->total()->cents);
        self::assertSame(1, $discount->forLine(0)->cents);
        self::assertSame(0, $discount->forLine(1)->cents);
    }

    #[Test]
    public function aCartWithoutSelectedProductsIsNotEligible(): void
    {
        $books = PricedLines::of(Fixtures::line('BOOK', 2500, 1, 10));

        self::assertFalse($this->strategy->isEligible($this->tshirt20, $books));

        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "TSHIRT20" does not apply to any product in the cart.');

        $this->strategy->calculateDiscount($this->tshirt20, $books);
    }

    #[Test]
    public function itValidatesThePercentage(): void
    {
        $this->strategy->assertValid($this->tshirt20);

        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Promotion "TSHIRT101" percentage must be between 1 and 100, got 101.');

        $this->strategy->assertValid(new Promotion('TSHIRT101', 'product_percentage', 101, ['TSHIRT']));
    }

    #[Test]
    public function aPromotionForAnUnknownProductIsNeverEligible(): void
    {
        $promotion = new Promotion('SOCKS20', 'product_percentage', 20, ['SOCKS']);

        self::assertFalse($this->strategy->isEligible($promotion, Fixtures::tshirtAndBookLines()));
    }
}
