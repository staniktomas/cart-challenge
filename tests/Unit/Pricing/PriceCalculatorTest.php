<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Cart\CartItem;
use App\Catalog\CatalogException;
use App\Catalog\InMemoryProductRepository;
use App\Catalog\Product;
use App\Catalog\ProductRepository;
use App\Catalog\ProductVariation;
use App\Pricing\LineBreakdown;
use App\Pricing\PriceBreakdown;
use App\Pricing\PriceCalculator;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Shared\Money;
use App\Shared\VatRate;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PriceCalculator::class)]
#[CoversClass(PriceBreakdown::class)]
#[CoversClass(LineBreakdown::class)]
final class PriceCalculatorTest extends TestCase
{
    #[Test]
    public function itCalculatesTheWorkedExample(): void
    {
        $breakdown = $this->calculate(
            [['TSHIRT', 'TSHIRT-BLACK-XL', 2], ['BOOK', 'BOOK-PAPERBACK', 1]],
            shipping: 'COURIER',
            payment: 'CASH_ON_DELIVERY',
            promotion: 'TSHIRT20',
        );

        self::assertSame([
            'items' => [
                [
                    'productId' => 'TSHIRT',
                    'variationId' => 'TSHIRT-BLACK-XL',
                    'quantity' => 2,
                    'unitNetPrice' => 2199,
                    'netSubtotal' => 4398,
                    'discount' => 880,
                    'discountedNetSubtotal' => 3518,
                    'vatRate' => 20,
                    'vat' => 704,
                    'grossSubtotal' => 4222,
                ],
                [
                    'productId' => 'BOOK',
                    'variationId' => 'BOOK-PAPERBACK',
                    'quantity' => 1,
                    'unitNetPrice' => 2500,
                    'netSubtotal' => 2500,
                    'discount' => 0,
                    'discountedNetSubtotal' => 2500,
                    'vatRate' => 10,
                    'vat' => 250,
                    'grossSubtotal' => 2750,
                ],
            ],
            'productsNetSubtotal' => 6898,
            'productDiscount' => 880,
            'discountedProductsNetSubtotal' => 6018,
            'shippingNet' => 499,
            'paymentNet' => 250,
            'netTotal' => 6767,
            'vatBreakdown' => [10 => 250, 20 => 854],
            'vatTotal' => 1104,
            'grossTotal' => 7871,
        ], $breakdown->toArray());
    }

    #[Test]
    public function anEmptyCartCostsNothingEvenWithShippingAndPaymentSelected(): void
    {
        $breakdown = $this->calculate([], shipping: 'EXPRESS', payment: 'CASH_ON_DELIVERY');

        self::assertSame([], $breakdown->toArray()['items']);
        self::assertSame(0, $breakdown->shippingNet->cents);
        self::assertSame(0, $breakdown->paymentNet->cents);
        self::assertSame(0, $breakdown->grossTotal->cents);
        self::assertSame(
            '{"items":[],"productsNetSubtotal":0,"productDiscount":0,"discountedProductsNetSubtotal":0,'
            . '"shippingNet":0,"paymentNet":0,"netTotal":0,"vatBreakdown":{},"vatTotal":0,"grossTotal":0}',
            json_encode($breakdown),
        );
    }

    #[Test]
    public function aPromotionOnAnEmptyCartIsNotApplicable(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "SAVE10" does not apply to any product in the cart.');

        $this->calculate([], promotion: 'SAVE10');
    }

    #[Test]
    public function anIneligiblePromotionIsReportedInsteadOfIgnored(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "TSHIRT20" does not apply to any product in the cart.');

        $this->calculate([['BOOK', 'BOOK-PAPERBACK', 1]], promotion: 'TSHIRT20');
    }

    #[Test]
    public function anUnsupportedPromotionTypeIsReported(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "BOGO" has unsupported type "buy_one_get_one".');

        new PriceCalculator(Fixtures::products(), Fixtures::promotionStrategies())->calculate(
            [new CartItem('BOOK', 'BOOK-PAPERBACK', 1)],
            promotion: new Promotion('BOGO', 'buy_one_get_one', 1, null),
        );
    }

    #[Test]
    public function itRevalidatesVariationsThroughTheRepository(): void
    {
        $this->expectException(CatalogException::class);
        $this->expectExceptionMessage('Variation "TSHIRT-RED-XL" of product "TSHIRT" is not available.');

        $this->calculate([['TSHIRT', 'TSHIRT-RED-XL', 1]]);
    }

    #[Test]
    public function save10IsAllocatedAcrossVatRatesBeforeVat(): void
    {
        $breakdown = $this->calculate(
            [['TSHIRT', 'TSHIRT-BLACK-XL', 2], ['BOOK', 'BOOK-PAPERBACK', 1]],
            shipping: 'COURIER',
            payment: 'CASH_ON_DELIVERY',
            promotion: 'SAVE10',
        )->toArray();

        self::assertSame([440, 250], array_column($breakdown['items'], 'discount'));
        self::assertSame([792, 225], array_column($breakdown['items'], 'vat'));
        self::assertSame(690, $breakdown['productDiscount']);
        self::assertSame(250, $breakdown['paymentNet'], 'payment charge is not affected by promotions');
        self::assertSame([10 => 225, 20 => 942], $breakdown['vatBreakdown']);
        self::assertSame(8124, $breakdown['grossTotal']);
    }

    /** @return iterable<string, array{list<array{string, string, int}>, ?string, int}> */
    public static function shippingScenarios(): iterable
    {
        yield 'below threshold is charged' => [[['ITEM', 'ITEM-9999', 1]], null, 499];
        yield 'at threshold is free' => [[['ITEM', 'ITEM-10000', 1]], null, 0];
        yield 'above threshold is free' => [[['ITEM', 'ITEM-10001', 1]], null, 0];
        yield 'threshold uses discounted subtotal' => [[['ITEM', 'ITEM-11000', 1]], 'MINUS2000', 499];
        yield 'without discount the same cart ships free' => [[['ITEM', 'ITEM-11000', 1]], null, 0];
    }

    /** @param list<array{string, string, int}> $items */
    #[Test]
    #[DataProvider('shippingScenarios')]
    public function freeShippingDependsOnTheDiscountedProductSubtotal(array $items, ?string $promotion, int $expectedShipping): void
    {
        $breakdown = $this->calculateWithCustomCatalog($items, 'COURIER', 'CASH_ON_DELIVERY', $promotion);

        self::assertSame($expectedShipping, $breakdown->shippingNet->cents);
        self::assertSame(250, $breakdown->paymentNet->cents, 'payment never counts towards the threshold');
    }

    #[Test]
    public function freeShippingAndFreePaymentAddNoVat(): void
    {
        $breakdown = $this->calculateWithCustomCatalog([['BOOK', 'BOOK-PAMPHLET', 100]], 'COURIER', 'CARD', null);

        self::assertSame(0, $breakdown->shippingNet->cents);
        self::assertSame(0, $breakdown->paymentNet->cents);
        self::assertSame([10 => 3000], $breakdown->toArray()['vatBreakdown']);
    }

    #[Test]
    public function withoutShippingAndPaymentOnlyProductsArePriced(): void
    {
        $breakdown = $this->calculate([['BOOK', 'BOOK-HARDCOVER', 1]]);

        self::assertSame(0, $breakdown->shippingNet->cents);
        self::assertSame(0, $breakdown->paymentNet->cents);
        self::assertSame(3850, $breakdown->grossTotal->cents);
    }

    #[Test]
    public function aFixedDiscountCanZeroALineButNeverMakeItNegative(): void
    {
        $line = $this->calculateWithCustomCatalog([['BOOK', 'BOOK-PAMPHLET', 1]], null, null, 'BOOK500')->toArray()['items'][0];

        self::assertSame(300, $line['discount']);
        self::assertSame(0, $line['discountedNetSubtotal']);
        self::assertSame(0, $line['vat']);
        self::assertSame(0, $line['grossSubtotal']);
    }

    #[Test]
    public function aFullDiscountStillChargesShippingAndPayment(): void
    {
        $breakdown = $this->calculateWithCustomCatalog([['ITEM', 'ITEM-11000', 1]], 'COURIER', 'CASH_ON_DELIVERY', 'ALLFREE');

        self::assertSame(0, $breakdown->discountedProductsNetSubtotal->cents);
        self::assertSame(499, $breakdown->shippingNet->cents, 'a zero subtotal is below every free-shipping threshold');
        self::assertSame(250, $breakdown->paymentNet->cents);
        self::assertSame([20 => 150], $breakdown->toArray()['vatBreakdown']);
        self::assertSame(899, $breakdown->grossTotal->cents);
    }

    #[Test]
    public function anEligiblePromotionWhoseDiscountRoundsToZeroStillApplies(): void
    {
        // Decision: the "no silent zero discount" rule targets carts without applicable products only.
        $breakdown = $this->calculateWithCustomCatalog([['STICKER', 'STICKER-A', 1]], null, null, 'ONEPERCENT');

        self::assertSame(0, $breakdown->productDiscount->cents);
        self::assertSame(6, $breakdown->grossTotal->cents);
    }

    #[Test]
    public function vatIsRoundedPerLineNotPerRate(): void
    {
        $breakdown = $this->calculateWithCustomCatalog([['STICKER', 'STICKER-A', 1], ['STICKER', 'STICKER-B', 1]], null, null, null);

        self::assertSame([1, 1], array_column($breakdown->toArray()['items'], 'vat'));
        self::assertSame([10 => 2], $breakdown->toArray()['vatBreakdown']);
    }

    #[Test]
    public function aZeroVatRateStillEncodesTheBreakdownAsAnObject(): void
    {
        $breakdown = $this->calculateWithCustomCatalog([['GIFT', 'GIFT-10', 1]], null, null, null);

        self::assertStringContainsString('"vatBreakdown":{"0":0}', (string) json_encode($breakdown));
    }

    #[Test]
    public function itKeepsCartLineOrder(): void
    {
        $items = $this->calculate([['BOOK', 'BOOK-PAPERBACK', 1], ['TSHIRT', 'TSHIRT-NAVY-M', 1], ['BOOK', 'BOOK-HARDCOVER', 1]])
            ->toArray()['items'];

        self::assertSame(['BOOK-PAPERBACK', 'TSHIRT-NAVY-M', 'BOOK-HARDCOVER'], array_column($items, 'variationId'));
    }

    #[Test]
    public function anyProductRepositoryImplementationCanBeUsed(): void
    {
        $repository = new class () implements ProductRepository {
            public function getProduct(string $productId): Product
            {
                return new Product($productId, 'Remote product', new VatRate(20));
            }

            public function getVariation(string $productId, string $variationId): ProductVariation
            {
                return new ProductVariation($variationId, Money::cents(1000), true);
            }
        };

        $breakdown = new PriceCalculator($repository, Fixtures::promotionStrategies())
            ->calculate([new CartItem('REMOTE', 'REMOTE-1', 3)]);

        self::assertSame(3600, $breakdown->grossTotal->cents);
    }

    /** @return iterable<string, array{list<array{string, string, int}>, ?string, ?string, ?string}> */
    public static function scenarios(): iterable
    {
        $worked = [['TSHIRT', 'TSHIRT-BLACK-XL', 2], ['BOOK', 'BOOK-PAPERBACK', 1]];

        yield 'worked example' => [$worked, 'COURIER', 'CASH_ON_DELIVERY', 'TSHIRT20'];
        yield 'save10 express card' => [$worked, 'EXPRESS', 'CARD', 'SAVE10'];
        yield 'book500 pickup' => [$worked, 'PICKUP', 'BANK_TRANSFER', 'BOOK500'];
        yield 'no options' => [$worked, null, null, null];
        yield 'many variations save10' => [
            [['TSHIRT', 'TSHIRT-BLACK-M', 3], ['TSHIRT', 'TSHIRT-NAVY-M', 1], ['BOOK', 'BOOK-HARDCOVER', 2], ['BOOK', 'BOOK-PAPERBACK', 1]],
            'COURIER',
            'CASH_ON_DELIVERY',
            'SAVE10',
        ];
        yield 'two books book500' => [[['BOOK', 'BOOK-PAPERBACK', 1], ['BOOK', 'BOOK-HARDCOVER', 1]], 'COURIER', 'CARD', 'BOOK500'];
        yield 'free courier' => [[['TSHIRT', 'TSHIRT-BLACK-XL', 5]], 'COURIER', 'CASH_ON_DELIVERY', null];
        yield 'tshirt20 several tshirts' => [[['TSHIRT', 'TSHIRT-BLACK-M', 1], ['TSHIRT', 'TSHIRT-NAVY-M', 7]], 'PICKUP', 'CARD', 'TSHIRT20'];
    }

    /** @param list<array{string, string, int}> $items */
    #[Test]
    #[DataProvider('scenarios')]
    public function theBreakdownIsAlwaysInternallyConsistent(array $items, ?string $shipping, ?string $payment, ?string $promotion): void
    {
        $breakdown = $this->calculate($items, $shipping, $payment, $promotion)->toArray();
        $lines = $breakdown['items'];

        self::assertSame(
            $breakdown['netTotal'],
            $breakdown['discountedProductsNetSubtotal'] + $breakdown['shippingNet'] + $breakdown['paymentNet'],
        );
        self::assertSame($breakdown['grossTotal'], $breakdown['netTotal'] + $breakdown['vatTotal']);
        self::assertSame($breakdown['vatTotal'], array_sum($breakdown['vatBreakdown']));
        self::assertSame($breakdown['productDiscount'], array_sum(array_column($lines, 'discount')));
        self::assertSame($breakdown['productsNetSubtotal'], array_sum(array_column($lines, 'netSubtotal')));
        self::assertSame(
            $breakdown['discountedProductsNetSubtotal'],
            $breakdown['productsNetSubtotal'] - $breakdown['productDiscount'],
        );
        foreach ($lines as $line) {
            self::assertSame($line['netSubtotal'], $line['unitNetPrice'] * $line['quantity']);
            self::assertSame($line['discountedNetSubtotal'], $line['netSubtotal'] - $line['discount']);
            self::assertSame($line['grossSubtotal'], $line['discountedNetSubtotal'] + $line['vat']);
            self::assertGreaterThanOrEqual(0, $line['discountedNetSubtotal']);
        }
        $rates = array_keys($breakdown['vatBreakdown']);
        $sorted = $rates;
        sort($sorted);
        self::assertSame($sorted, $rates, 'VAT breakdown is sorted by rate');
    }

    /** @param list<array{string, string, int}> $items */
    private function calculate(array $items, ?string $shipping = null, ?string $payment = null, ?string $promotion = null): PriceBreakdown
    {
        return new PriceCalculator(Fixtures::products(), Fixtures::promotionStrategies())->calculate(
            array_map(static fn (array $item): CartItem => new CartItem(...$item), $items),
            $shipping === null ? null : Fixtures::shippingMethods()->get($shipping),
            $payment === null ? null : Fixtures::paymentMethods()->get($payment),
            $promotion === null ? null : Fixtures::promotions()->get($promotion),
        );
    }

    /** @param list<array{string, string, int}> $items */
    private function calculateWithCustomCatalog(array $items, ?string $shipping, ?string $payment, ?string $promotion): PriceBreakdown
    {
        $catalog = new InMemoryProductRepository(
            new Product(
                'ITEM',
                'Priced item',
                new VatRate(20),
                ...array_map(
                    static fn (int $price): ProductVariation => new ProductVariation("ITEM-{$price}", Money::cents($price), true),
                    [9999, 10000, 10001, 11000],
                ),
            ),
            new Product('BOOK', 'Pamphlet', new VatRate(10), new ProductVariation('BOOK-PAMPHLET', Money::cents(300), true)),
            new Product(
                'STICKER',
                'Sticker',
                new VatRate(10),
                new ProductVariation('STICKER-A', Money::cents(5), true),
                new ProductVariation('STICKER-B', Money::cents(5), true),
            ),
            new Product('GIFT', 'Gift card', new VatRate(0), new ProductVariation('GIFT-10', Money::cents(1000), true)),
        );
        $promotions = [
            'MINUS2000' => new Promotion('MINUS2000', 'product_fixed', 2000, null),
            'BOOK500' => Fixtures::promotions()->get('BOOK500'),
            'ALLFREE' => new Promotion('ALLFREE', 'percentage', 100, null),
            'ONEPERCENT' => new Promotion('ONEPERCENT', 'percentage', 1, null),
        ];

        return new PriceCalculator($catalog, Fixtures::promotionStrategies())->calculate(
            array_map(static fn (array $item): CartItem => new CartItem(...$item), $items),
            $shipping === null ? null : Fixtures::shippingMethods()->get($shipping),
            $payment === null ? null : Fixtures::paymentMethods()->get($payment),
            $promotion === null ? null : $promotions[$promotion],
        );
    }
}
