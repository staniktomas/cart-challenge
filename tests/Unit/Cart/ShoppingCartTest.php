<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cart;

use App\Cart\CartException;
use App\Cart\ShoppingCart;
use App\Catalog\CatalogException;
use App\Checkout\CheckoutOptionNotFound;
use App\Pricing\Promotion\InMemoryPromotionRepository;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Shared\DomainError;
use App\Shared\InvalidArgument;
use App\Tests\Fixtures\Fixtures;
use App\Tests\Fixtures\MutableCatalog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ShoppingCart::class)]
#[CoversClass(CartException::class)]
final class ShoppingCartTest extends TestCase
{
    private ShoppingCart $cart;

    protected function setUp(): void
    {
        $this->cart = Fixtures::cart();
    }

    // --- items ---------------------------------------------------------------------------------

    #[Test]
    public function aNewCartIsEmpty(): void
    {
        self::assertSame([], $this->cart->items());
        self::assertNull($this->cart->shippingMethod());
        self::assertNull($this->cart->paymentMethod());
        self::assertNull($this->cart->promotion());
        self::assertSame(0, $this->cart->calculate()->grossTotal->cents);
    }

    #[Test]
    public function itAddsItems(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        self::assertSame(
            [['TSHIRT', 'TSHIRT-BLACK-XL', 2], ['BOOK', 'BOOK-PAPERBACK', 1]],
            $this->itemsAsArray(),
        );
    }

    #[Test]
    public function addingTheSameVariationMergesQuantities(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 1);

        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 3]], $this->itemsAsArray());
    }

    #[Test]
    public function anotherVariationOfTheSameProductIsASeparateLine(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-M', 1);

        self::assertSame(
            [['TSHIRT', 'TSHIRT-BLACK-XL', 2], ['TSHIRT', 'TSHIRT-BLACK-M', 1]],
            $this->itemsAsArray(),
        );
    }

    /** @return iterable<string, array{string, string, int, class-string<DomainError>, string}> */
    public static function invalidAdditions(): iterable
    {
        yield 'empty product id' => ['', 'TSHIRT-BLACK-XL', 1, InvalidArgument::class, 'productId must be a non-empty string.'];
        yield 'blank variation id' => ['TSHIRT', ' ', 1, InvalidArgument::class, 'variationId must be a non-empty string.'];
        yield 'zero quantity' => ['TSHIRT', 'TSHIRT-BLACK-XL', 0, InvalidArgument::class, 'quantity must be a positive integer, got 0.'];
        yield 'negative quantity' => ['TSHIRT', 'TSHIRT-BLACK-XL', -2, InvalidArgument::class, 'quantity must be a positive integer, got -2.'];
        yield 'unknown product' => ['SOCKS', 'SOCKS-M', 1, CatalogException::class, 'Product "SOCKS" does not exist.'];
        yield 'unknown variation' => ['TSHIRT', 'TSHIRT-PINK-S', 1, CatalogException::class, 'Variation "TSHIRT-PINK-S" does not exist for product "TSHIRT".'];
        yield 'variation of another product' => ['BOOK', 'TSHIRT-BLACK-XL', 1, CatalogException::class, 'Variation "TSHIRT-BLACK-XL" belongs to product "TSHIRT", not "BOOK".'];
        yield 'unavailable variation' => ['TSHIRT', 'TSHIRT-RED-XL', 1, CatalogException::class, 'Variation "TSHIRT-RED-XL" of product "TSHIRT" is not available.'];
        yield 'quantity above maximum' => ['TSHIRT', 'TSHIRT-BLACK-XL', 1000, InvalidArgument::class, 'quantity must be at most 999, got 1000.'];
        yield 'merged quantity above maximum' => ['BOOK', 'BOOK-PAPERBACK', 999, InvalidArgument::class, 'quantity must be at most 999, got 1000.'];
    }

    /** @param class-string<DomainError> $error */
    #[Test]
    #[DataProvider('invalidAdditions')]
    public function invalidAdditionsAreRejectedAndLeaveTheCartUnchanged(
        string $productId,
        string $variationId,
        int $quantity,
        string $error,
        string $message,
    ): void {
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        try {
            $this->cart->addItem($productId, $variationId, $quantity);
            self::fail('Expected a domain error.');
        } catch (DomainError $exception) {
            self::assertInstanceOf($error, $exception);
            self::assertSame($message, $exception->getMessage());
        }

        self::assertSame([['BOOK', 'BOOK-PAPERBACK', 1]], $this->itemsAsArray());
    }

    /** @return iterable<string, array{\Closure(ShoppingCart): void, string}> */
    public static function invalidIdentifiers(): iterable
    {
        yield 'add padded product' => [static fn (ShoppingCart $cart) => $cart->addItem(' TSHIRT', 'TSHIRT-BLACK-XL', 1), 'productId must not have leading or trailing whitespace.'];
        yield 'remove blank product' => [static fn (ShoppingCart $cart) => $cart->removeItem('', 'TSHIRT-BLACK-XL'), 'productId must be a non-empty string.'];
        yield 'remove blank variation' => [static fn (ShoppingCart $cart) => $cart->removeItem('TSHIRT', ' '), 'variationId must be a non-empty string.'];
        yield 'update padded variation' => [static fn (ShoppingCart $cart) => $cart->updateQuantity('TSHIRT', 'TSHIRT-BLACK-XL ', 1), 'variationId must not have leading or trailing whitespace.'];
        yield 'change from blank variation' => [static fn (ShoppingCart $cart) => $cart->changeVariation('TSHIRT', '', 'TSHIRT-BLACK-M'), 'variationId must be a non-empty string.'];
        yield 'change to blank variation' => [static fn (ShoppingCart $cart) => $cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', ''), 'variationId must be a non-empty string.'];
        yield 'change to padded variation' => [static fn (ShoppingCart $cart) => $cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', ' TSHIRT-BLACK-M'), 'variationId must not have leading or trailing whitespace.'];
        yield 'blank shipping' => [static fn (ShoppingCart $cart) => $cart->setShippingMethod(''), 'shippingMethod must be a non-empty string.'];
        yield 'padded payment' => [static fn (ShoppingCart $cart) => $cart->setPaymentMethod(' CARD'), 'paymentMethod must not have leading or trailing whitespace.'];
        yield 'blank promotion' => [static fn (ShoppingCart $cart) => $cart->applyPromotion(' '), 'promotionCode must be a non-empty string.'];
    }

    /** @param \Closure(ShoppingCart): void $operation */
    #[Test]
    #[DataProvider('invalidIdentifiers')]
    public function invalidIdentifiersAreRejectedBeforeAnyLookup(\Closure $operation, string $message): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->setShippingMethod('COURIER');
        $this->cart->setPaymentMethod('CARD');
        $this->cart->applyPromotion('SAVE10');
        $before = $this->cart->calculate();

        try {
            $operation($this->cart);
            self::fail('Expected an invalid argument.');
        } catch (InvalidArgument $exception) {
            self::assertSame($message, $exception->getMessage());
        }

        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 2]], $this->itemsAsArray());
        self::assertSame('COURIER', $this->cart->shippingMethod()?->code);
        self::assertSame('CARD', $this->cart->paymentMethod()?->code);
        self::assertSame('SAVE10', $this->cart->promotion()?->code);
        self::assertEquals($before, $this->cart->calculate());
    }

    #[Test]
    public function itRemovesItems(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        $this->cart->removeItem('TSHIRT', 'TSHIRT-BLACK-XL');

        self::assertSame([['BOOK', 'BOOK-PAPERBACK', 1]], $this->itemsAsArray());
    }

    #[Test]
    public function aRemovedItemAddedAgainGoesToTheEnd(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        $this->cart->removeItem('TSHIRT', 'TSHIRT-BLACK-XL');
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 1);

        self::assertSame(
            [['BOOK', 'BOOK-PAPERBACK', 1], ['TSHIRT', 'TSHIRT-BLACK-XL', 1]],
            $this->itemsAsArray(),
        );
    }

    #[Test]
    public function removingFromAnEmptyCartFails(): void
    {
        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Item "TSHIRT-BLACK-XL" of product "TSHIRT" is not in the cart.');

        $this->cart->removeItem('TSHIRT', 'TSHIRT-BLACK-XL');
    }

    #[Test]
    public function removingAnItemThatIsNotInTheCartFails(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Item "TSHIRT-BLACK-M" of product "TSHIRT" is not in the cart.');

        $this->cart->removeItem('TSHIRT', 'TSHIRT-BLACK-M');
    }

    #[Test]
    public function itUpdatesQuantities(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        $this->cart->updateQuantity('TSHIRT', 'TSHIRT-BLACK-XL', 5);

        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 5]], $this->itemsAsArray());
    }

    /** @return iterable<string, array{int, string}> */
    public static function invalidQuantities(): iterable
    {
        yield 'zero is not a removal' => [0, 'quantity must be a positive integer, got 0.'];
        yield 'negative' => [-1, 'quantity must be a positive integer, got -1.'];
        yield 'above maximum' => [1000, 'quantity must be at most 999, got 1000.'];
    }

    #[Test]
    #[DataProvider('invalidQuantities')]
    public function updatingToAnInvalidQuantityFailsAndKeepsTheItem(int $quantity, string $message): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        try {
            $this->cart->updateQuantity('TSHIRT', 'TSHIRT-BLACK-XL', $quantity);
            self::fail('Expected an invalid argument.');
        } catch (InvalidArgument $exception) {
            self::assertSame($message, $exception->getMessage());
        }

        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 2]], $this->itemsAsArray());
    }

    #[Test]
    public function updatingAnItemThatIsNotInTheCartFails(): void
    {
        $this->expectException(CartException::class);

        $this->cart->updateQuantity('BOOK', 'BOOK-PAPERBACK', 2);
    }

    // --- variations ----------------------------------------------------------------------------

    #[Test]
    public function itChangesTheVariationKeepingPositionAndQuantity(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', 'TSHIRT-BLACK-M');

        self::assertSame(
            [['TSHIRT', 'TSHIRT-BLACK-M', 2], ['BOOK', 'BOOK-PAPERBACK', 1]],
            $this->itemsAsArray(),
        );
        self::assertSame(1999, $this->cart->calculate()->items[0]->line->unitNetPrice->cents);
    }

    #[Test]
    public function changingToAVariationAlreadyInTheCartMergesTheLines(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-M', 1);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', 'TSHIRT-BLACK-M');

        self::assertSame(
            [['BOOK', 'BOOK-PAPERBACK', 1], ['TSHIRT', 'TSHIRT-BLACK-M', 3]],
            $this->itemsAsArray(),
        );
    }

    #[Test]
    public function aMergeAboveTheMaximumQuantityFailsAndKeepsBothLines(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-M', 500);
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 500);

        try {
            $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', 'TSHIRT-BLACK-M');
            self::fail('Expected an invalid argument.');
        } catch (InvalidArgument $exception) {
            self::assertSame('quantity must be at most 999, got 1000.', $exception->getMessage());
        }

        self::assertSame(
            [['TSHIRT', 'TSHIRT-BLACK-M', 500], ['TSHIRT', 'TSHIRT-BLACK-XL', 500]],
            $this->itemsAsArray(),
        );
    }

    #[Test]
    public function changingToTheSameVariationChangesNothing(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', 'TSHIRT-BLACK-XL');

        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 2]], $this->itemsAsArray());
    }

    #[Test]
    public function changingAVariationThatIsNotInTheCartFails(): void
    {
        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Item "TSHIRT-BLACK-XL" of product "TSHIRT" is not in the cart.');

        $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', 'TSHIRT-BLACK-M');
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidTargetVariations(): iterable
    {
        yield 'unavailable' => ['TSHIRT-RED-XL', 'Variation "TSHIRT-RED-XL" of product "TSHIRT" is not available.'];
        yield 'of another product' => ['BOOK-PAPERBACK', 'Variation "BOOK-PAPERBACK" belongs to product "BOOK", not "TSHIRT".'];
        yield 'unknown' => ['TSHIRT-GOLD-XL', 'Variation "TSHIRT-GOLD-XL" does not exist for product "TSHIRT".'];
    }

    #[Test]
    #[DataProvider('invalidTargetVariations')]
    public function changingToAnInvalidVariationFailsAndKeepsTheItem(string $variationId, string $message): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        try {
            $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', $variationId);
            self::fail('Expected a catalog error.');
        } catch (CatalogException $exception) {
            self::assertSame($message, $exception->getMessage());
        }

        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 2]], $this->itemsAsArray());
    }

    // --- shipping & payment --------------------------------------------------------------------

    #[Test]
    public function itSelectsAndChangesShippingAndPaymentMethods(): void
    {
        $this->cart->setShippingMethod('COURIER');
        $this->cart->setPaymentMethod('CARD');
        self::assertSame('COURIER', $this->cart->shippingMethod()?->code);
        self::assertSame('CARD', $this->cart->paymentMethod()?->code);

        $this->cart->setShippingMethod('EXPRESS');
        $this->cart->setPaymentMethod('CASH_ON_DELIVERY');
        self::assertSame('EXPRESS', $this->cart->shippingMethod()?->code);
        self::assertSame('CASH_ON_DELIVERY', $this->cart->paymentMethod()?->code);
    }

    #[Test]
    public function anUnknownShippingMethodKeepsThePreviousSelection(): void
    {
        $this->cart->setShippingMethod('COURIER');

        try {
            $this->cart->setShippingMethod('TELEPORT');
            self::fail('Expected an unknown shipping method.');
        } catch (CheckoutOptionNotFound $exception) {
            self::assertSame('Shipping method "TELEPORT" does not exist.', $exception->getMessage());
        }

        self::assertSame('COURIER', $this->cart->shippingMethod()?->code);
    }

    #[Test]
    public function anUnknownPaymentMethodKeepsThePreviousSelection(): void
    {
        $this->cart->setPaymentMethod('CARD');

        try {
            $this->cart->setPaymentMethod('BITCOIN');
            self::fail('Expected an unknown payment method.');
        } catch (CheckoutOptionNotFound $exception) {
            self::assertSame('Payment method "BITCOIN" does not exist.', $exception->getMessage());
        }

        self::assertSame('CARD', $this->cart->paymentMethod()?->code);
    }

    // --- promotions ----------------------------------------------------------------------------

    #[Test]
    public function itAppliesAndRemovesAPromotion(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        $this->cart->applyPromotion('TSHIRT20');
        self::assertSame('TSHIRT20', $this->cart->promotion()?->code);
        self::assertSame(880, $this->cart->calculate()->productDiscount->cents);

        $this->cart->removePromotion();
        self::assertNull($this->cart->promotion());
        self::assertSame(0, $this->cart->calculate()->productDiscount->cents);
    }

    #[Test]
    public function removingAPromotionWhenNoneIsActiveIsHarmless(): void
    {
        $this->cart->removePromotion();

        self::assertNull($this->cart->promotion());
    }

    #[Test]
    public function onlyOnePromotionIsActive(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        $this->cart->applyPromotion('TSHIRT20');
        $this->cart->applyPromotion('BOOK500');

        self::assertSame('BOOK500', $this->cart->promotion()?->code);
        self::assertSame(500, $this->cart->calculate()->productDiscount->cents);
    }

    #[Test]
    public function anUnknownPromotionIsRejected(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);

        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "FREE100" does not exist.');

        $this->cart->applyPromotion('FREE100');
    }

    #[Test]
    public function anUnknownPromotionKeepsTheActiveOne(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->applyPromotion('SAVE10');

        try {
            $this->cart->applyPromotion('FREE100');
            self::fail('Expected an unknown promotion.');
        } catch (PromotionException $exception) {
            self::assertSame('Promotion "FREE100" does not exist.', $exception->getMessage());
        }

        self::assertSame('SAVE10', $this->cart->promotion()?->code);
    }

    #[Test]
    public function applyingTheSamePromotionTwiceChangesNothing(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->applyPromotion('TSHIRT20');
        $once = $this->cart->calculate();

        $this->cart->applyPromotion('TSHIRT20');

        self::assertSame('TSHIRT20', $this->cart->promotion()?->code);
        self::assertEquals($once, $this->cart->calculate());
    }

    #[Test]
    public function aSoldOutItemBlocksApplyingAPromotionAndKeepsThePreviousOne(): void
    {
        // Decision: applyPromotion() validates the whole cart, so any domain error rolls the promotion back.
        $catalog = new MutableCatalog();
        $cart = Fixtures::cart(products: $catalog);
        $cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
        $cart->applyPromotion('TSHIRT20');

        $catalog->sellOut('BOOK-PAPERBACK');

        try {
            $cart->applyPromotion('SAVE10');
            self::fail('Expected a catalog error.');
        } catch (CatalogException $exception) {
            self::assertSame('Variation "BOOK-PAPERBACK" of product "BOOK" is not available.', $exception->getMessage());
        }

        self::assertSame('TSHIRT20', $cart->promotion()?->code);
    }

    #[Test]
    public function aPromotionCannotBeAppliedToAnEmptyCart(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "SAVE10" does not apply to any product in the cart.');

        $this->cart->applyPromotion('SAVE10');
    }

    #[Test]
    public function anIneligiblePromotionIsRejectedAndThePreviousOneKept(): void
    {
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
        $this->cart->applyPromotion('BOOK500');

        try {
            $this->cart->applyPromotion('TSHIRT20');
            self::fail('Expected an ineligible promotion.');
        } catch (PromotionException $exception) {
            self::assertSame('Promotion "TSHIRT20" does not apply to any product in the cart.', $exception->getMessage());
        }

        self::assertSame('BOOK500', $this->cart->promotion()?->code);
    }

    #[Test]
    public function aPromotionOfAnUnsupportedTypeIsRejected(): void
    {
        $cart = Fixtures::cart(promotions: new InMemoryPromotionRepository(new Promotion('BOGO', 'buy_one_get_one', 1, null)));
        $cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        try {
            $cart->applyPromotion('BOGO');
            self::fail('Expected an unsupported promotion.');
        } catch (PromotionException $exception) {
            self::assertSame('Promotion "BOGO" has unsupported type "buy_one_get_one".', $exception->getMessage());
        }

        self::assertNull($cart->promotion());
    }

    #[Test]
    public function removingTheLastEligibleItemMakesTheActivePromotionAnError(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
        $this->cart->applyPromotion('TSHIRT20');

        $this->cart->removeItem('TSHIRT', 'TSHIRT-BLACK-XL');

        try {
            $this->cart->calculate();
            self::fail('An ineligible promotion must not be silently ignored.');
        } catch (PromotionException $exception) {
            self::assertSame('Promotion "TSHIRT20" does not apply to any product in the cart.', $exception->getMessage());
        }

        $this->cart->removePromotion();
        self::assertSame(2750, $this->cart->calculate()->grossTotal->cents);
    }

    // --- calculation ---------------------------------------------------------------------------

    #[Test]
    public function theCalculationFollowsEveryStateChange(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        self::assertSame(5278, $this->cart->calculate()->grossTotal->cents);

        $this->cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
        self::assertSame(8028, $this->cart->calculate()->grossTotal->cents);

        $this->cart->setShippingMethod('COURIER');
        self::assertSame(8627, $this->cart->calculate()->grossTotal->cents);

        $this->cart->setPaymentMethod('CASH_ON_DELIVERY');
        self::assertSame(8927, $this->cart->calculate()->grossTotal->cents);

        $this->cart->applyPromotion('TSHIRT20');
        self::assertSame(7871, $this->cart->calculate()->grossTotal->cents);

        $this->cart->updateQuantity('TSHIRT', 'TSHIRT-BLACK-XL', 1);
        self::assertSame(5760, $this->cart->calculate()->grossTotal->cents);

        $this->cart->changeVariation('TSHIRT', 'TSHIRT-BLACK-XL', 'TSHIRT-BLACK-M');
        self::assertSame(5568, $this->cart->calculate()->grossTotal->cents);
    }

    #[Test]
    public function calculatingIsSideEffectFree(): void
    {
        $this->cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $this->cart->setShippingMethod('COURIER');
        $this->cart->applyPromotion('SAVE10');

        $first = $this->cart->calculate();
        $second = $this->cart->calculate();

        self::assertEquals($first, $second);
        self::assertSame([['TSHIRT', 'TSHIRT-BLACK-XL', 2]], $this->itemsAsArray());
    }

    #[Test]
    public function aVariationThatBecameUnavailableIsReportedOnCalculation(): void
    {
        $catalog = new MutableCatalog();
        $cart = Fixtures::cart(products: $catalog);
        $cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);

        $catalog->sellOut('BOOK-PAPERBACK');

        $this->expectException(CatalogException::class);
        $this->expectExceptionMessage('Variation "BOOK-PAPERBACK" of product "BOOK" is not available.');

        $cart->calculate();
    }

    /** @return list<array{string, string, int}> */
    private function itemsAsArray(): array
    {
        return array_map(
            static fn ($item): array => [$item->productId, $item->variationId, $item->quantity],
            $this->cart->items(),
        );
    }
}
