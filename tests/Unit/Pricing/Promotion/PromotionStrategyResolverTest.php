<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\PricedLines;
use App\Pricing\Promotion\Discount;
use App\Pricing\Promotion\OrderPercentagePromotionStrategy;
use App\Pricing\Promotion\ProductFixedPromotionStrategy;
use App\Pricing\Promotion\ProductPercentagePromotionStrategy;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Pricing\Promotion\PromotionStrategy;
use App\Pricing\Promotion\PromotionStrategyResolver;
use App\Shared\InvalidArgument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PromotionStrategyResolver::class)]
#[CoversClass(PromotionException::class)]
final class PromotionStrategyResolverTest extends TestCase
{
    #[Test]
    public function itResolvesTheSupportingStrategy(): void
    {
        $order = new OrderPercentagePromotionStrategy();
        $product = new ProductPercentagePromotionStrategy();
        $fixed = new ProductFixedPromotionStrategy();
        $resolver = new PromotionStrategyResolver([$order, $product, $fixed]);

        self::assertSame($order, $resolver->resolve(new Promotion('SAVE10', 'percentage', 10, null)));
        self::assertSame($product, $resolver->resolve(new Promotion('TSHIRT20', 'product_percentage', 20, ['TSHIRT'])));
        self::assertSame($fixed, $resolver->resolve(new Promotion('BOOK500', 'product_fixed', 500, ['BOOK'])));
    }

    #[Test]
    public function itAcceptsAnyIterableOfStrategies(): void
    {
        $fixed = new ProductFixedPromotionStrategy();
        $resolver = new PromotionStrategyResolver((static fn () => yield $fixed)());

        $promotion = new Promotion('BOOK500', 'product_fixed', 500, ['BOOK']);
        self::assertSame($fixed, $resolver->resolve($promotion));
        self::assertSame($fixed, $resolver->resolve($promotion), 'a generator must not be consumed by the first lookup');
    }

    #[Test]
    public function theFirstSupportingStrategyWins(): void
    {
        $override = new class () implements PromotionStrategy {
            public function supports(Promotion $promotion): bool
            {
                return true;
            }

            public function isEligible(Promotion $promotion, PricedLines $lines): bool
            {
                return true;
            }

            public function calculateDiscount(Promotion $promotion, PricedLines $lines): Discount
            {
                return Discount::none();
            }

            public function assertValid(Promotion $promotion): void
            {
            }
        };
        $resolver = new PromotionStrategyResolver([$override, new OrderPercentagePromotionStrategy()]);

        self::assertSame($override, $resolver->resolve(new Promotion('SAVE10', 'percentage', 10, null)));
    }

    #[Test]
    public function itValidatesAPromotionWithItsStrategy(): void
    {
        $resolver = new PromotionStrategyResolver([new OrderPercentagePromotionStrategy()]);
        $resolver->assertValid(new Promotion('SAVE10', 'percentage', 10, null));

        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Promotion "SAVE150" percentage must be between 1 and 100, got 150.');

        $resolver->assertValid(new Promotion('SAVE150', 'percentage', 150, null));
    }

    #[Test]
    public function validatingAnUnsupportedTypeFails(): void
    {
        $resolver = new PromotionStrategyResolver([new OrderPercentagePromotionStrategy()]);

        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "BOGO" has unsupported type "buy_one_get_one".');

        $resolver->assertValid(new Promotion('BOGO', 'buy_one_get_one', 1, null));
    }

    #[Test]
    public function itRejectsUnsupportedPromotionTypes(): void
    {
        $resolver = new PromotionStrategyResolver([new OrderPercentagePromotionStrategy()]);

        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "BOGO" has unsupported type "buy_one_get_one".');

        $resolver->resolve(new Promotion('BOGO', 'buy_one_get_one', 1, null));
    }
}
