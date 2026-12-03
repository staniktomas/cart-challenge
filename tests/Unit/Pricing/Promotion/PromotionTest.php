<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\Promotion\Promotion;
use App\Shared\InvalidArgument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Promotion::class)]
final class PromotionTest extends TestCase
{
    #[Test]
    public function aPromotionWithoutProductIdsAppliesToEveryProduct(): void
    {
        $promotion = new Promotion('SAVE10', 'percentage', 10, null);

        self::assertSame('SAVE10', $promotion->code);
        self::assertSame('percentage', $promotion->type);
        self::assertSame(10, $promotion->value);
        self::assertNull($promotion->productIds);
        self::assertTrue($promotion->appliesToProduct('TSHIRT'));
        self::assertTrue($promotion->appliesToProduct('BOOK'));
    }

    #[Test]
    public function aPromotionWithProductIdsAppliesOnlyToThem(): void
    {
        $promotion = new Promotion('TSHIRT20', 'product_percentage', 20, ['TSHIRT']);

        self::assertTrue($promotion->appliesToProduct('TSHIRT'));
        self::assertFalse($promotion->appliesToProduct('BOOK'));
        self::assertFalse($promotion->appliesToProduct('tshirt'));
    }

    /** @return iterable<string, array{string, string, int, ?list<string>, string}> */
    public static function invalidPromotions(): iterable
    {
        yield 'blank code' => [' ', 'percentage', 10, null, 'promotionCode must be a non-empty string.'];
        yield 'blank type' => ['X', '', 10, null, 'promotionType must be a non-empty string.'];
        yield 'zero value' => ['X', 'percentage', 0, null, 'promotionValue must be a positive integer, got 0.'];
        yield 'negative value' => ['X', 'product_fixed', -500, ['BOOK'], 'promotionValue must be a positive integer, got -500.'];
        yield 'empty product list' => ['X', 'product_fixed', 500, [], 'Promotion "X" must target at least one product, or null for all products.'];
        yield 'blank product id' => ['X', 'product_fixed', 500, ['BOOK', ''], 'productId must be a non-empty string.'];
    }

    /** @param list<string>|null $productIds */
    #[Test]
    #[DataProvider('invalidPromotions')]
    public function itRejectsInvalidPromotions(string $code, string $type, int $value, ?array $productIds, string $message): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage($message);

        new Promotion($code, $type, $value, $productIds);
    }
}
