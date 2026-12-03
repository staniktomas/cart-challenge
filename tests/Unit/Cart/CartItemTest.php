<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cart;

use App\Cart\CartItem;
use App\Shared\InvalidArgument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CartItem::class)]
final class CartItemTest extends TestCase
{
    #[Test]
    public function itHoldsTheSelection(): void
    {
        $item = new CartItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        self::assertSame('TSHIRT', $item->productId);
        self::assertSame('TSHIRT-BLACK-XL', $item->variationId);
        self::assertSame(2, $item->quantity);
        self::assertTrue($item->matches('TSHIRT', 'TSHIRT-BLACK-XL'));
        self::assertFalse($item->matches('TSHIRT', 'TSHIRT-BLACK-M'));
        self::assertFalse($item->matches('BOOK', 'TSHIRT-BLACK-XL'));
    }

    #[Test]
    public function itIsImmutable(): void
    {
        $item = new CartItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        self::assertSame(5, $item->withQuantity(5)->quantity);
        self::assertSame(3, $item->addQuantity(1)->quantity);
        self::assertSame('TSHIRT-BLACK-M', $item->withVariation('TSHIRT-BLACK-M')->variationId);
        self::assertSame(2, $item->withVariation('TSHIRT-BLACK-M')->quantity);
        self::assertSame(2, $item->quantity);
        self::assertSame('TSHIRT-BLACK-XL', $item->variationId);
    }

    /** @return iterable<string, array{string, string, int, string}> */
    public static function invalidItems(): iterable
    {
        yield 'empty product' => ['', 'V', 1, 'productId must be a non-empty string.'];
        yield 'blank product' => ['  ', 'V', 1, 'productId must be a non-empty string.'];
        yield 'empty variation' => ['P', '', 1, 'variationId must be a non-empty string.'];
        yield 'zero quantity' => ['P', 'V', 0, 'quantity must be a positive integer, got 0.'];
        yield 'negative quantity' => ['P', 'V', -1, 'quantity must be a positive integer, got -1.'];
        yield 'quantity above maximum' => ['P', 'V', 1000, 'quantity must be at most 999, got 1000.'];
        yield 'huge quantity' => ['P', 'V', PHP_INT_MAX, 'quantity must be at most 999, got ' . PHP_INT_MAX . '.'];
    }

    #[Test]
    public function theMaximumQuantityIsAllowed(): void
    {
        self::assertSame(999, new CartItem('P', 'V', CartItem::MAX_QUANTITY)->quantity);
        self::assertSame(999, new CartItem('P', 'V', 998)->addQuantity(1)->quantity);
        self::assertSame(999, CartItem::validQuantity(999));
    }

    #[Test]
    #[DataProvider('invalidItems')]
    public function itRejectsInvalidItems(string $productId, string $variationId, int $quantity, string $message): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage($message);

        new CartItem($productId, $variationId, $quantity);
    }

    #[Test]
    public function itRejectsInvalidQuantityChanges(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('quantity must be a positive integer, got 0.');

        new CartItem('P', 'V', 1)->withQuantity(0);
    }

    #[Test]
    public function addedQuantityMustBePositive(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('quantity must be a positive integer, got -1.');

        new CartItem('P', 'V', 1)->addQuantity(-1);
    }

    #[Test]
    public function addingQuantityCannotExceedTheMaximum(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('quantity must be at most 999, got 1000.');

        new CartItem('P', 'V', 999)->addQuantity(1);
    }

    #[Test]
    public function addingAHugeQuantityCannotOverflow(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('quantity must be at most 999, got ' . PHP_INT_MAX . '.');

        new CartItem('P', 'V', 999)->addQuantity(PHP_INT_MAX);
    }

    #[Test]
    public function itRejectsBlankNewVariation(): void
    {
        $this->expectException(InvalidArgument::class);

        new CartItem('P', 'V', 1)->withVariation('');
    }
}
