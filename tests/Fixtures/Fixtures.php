<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Cart\ShoppingCart;
use App\Catalog\InMemoryProductRepository;
use App\Catalog\ProductRepository;
use App\Checkout\InMemoryPaymentMethodRepository;
use App\Checkout\InMemoryShippingMethodRepository;
use App\Pricing\PriceCalculator;
use App\Pricing\PricedLine;
use App\Pricing\PricedLines;
use App\Pricing\Promotion\InMemoryPromotionRepository;
use App\Pricing\Promotion\OrderPercentagePromotionStrategy;
use App\Pricing\Promotion\ProductFixedPromotionStrategy;
use App\Pricing\Promotion\ProductPercentagePromotionStrategy;
use App\Pricing\Promotion\PromotionRepository;
use App\Pricing\Promotion\PromotionStrategyResolver;
use App\Shared\Money;
use App\Shared\VatRate;

final class Fixtures
{
    public const string PRODUCTS_JSON = __DIR__ . '/../../products.json';
    private const string CONFIG_DIR = __DIR__ . '/../../config';

    public static function products(): InMemoryProductRepository
    {
        return InMemoryProductRepository::fromJsonFile(self::PRODUCTS_JSON);
    }

    public static function shippingMethods(): InMemoryShippingMethodRepository
    {
        return InMemoryShippingMethodRepository::fromArray(require self::CONFIG_DIR . '/shipping_methods.php');
    }

    public static function paymentMethods(): InMemoryPaymentMethodRepository
    {
        return InMemoryPaymentMethodRepository::fromArray(require self::CONFIG_DIR . '/payment_methods.php');
    }

    public static function promotions(): InMemoryPromotionRepository
    {
        return InMemoryPromotionRepository::fromArray(
            require self::CONFIG_DIR . '/promotions.php',
            self::promotionStrategies(),
        );
    }

    public static function promotionStrategies(): PromotionStrategyResolver
    {
        return new PromotionStrategyResolver([
            new OrderPercentagePromotionStrategy(),
            new ProductPercentagePromotionStrategy(),
            new ProductFixedPromotionStrategy(),
        ]);
    }

    public static function cart(
        ?ProductRepository $products = null,
        ?PromotionRepository $promotions = null,
    ): ShoppingCart {
        $products ??= self::products();

        return new ShoppingCart(
            $products,
            self::shippingMethods(),
            self::paymentMethods(),
            $promotions ?? self::promotions(),
            new PriceCalculator($products, self::promotionStrategies()),
        );
    }

    public static function line(string $productId, int $unitNetPrice, int $quantity = 1, int $vatRate = 20): PricedLine
    {
        return new PricedLine(
            $productId,
            "{$productId}-VARIATION",
            $quantity,
            Money::cents($unitNetPrice),
            new VatRate($vatRate),
        );
    }

    /** T-shirt EUR 50.00 (VAT 20) and book EUR 30.00 (VAT 10), as in the promotion examples. */
    public static function tshirtAndBookLines(): PricedLines
    {
        return PricedLines::of(self::line('TSHIRT', 2500, 2), self::line('BOOK', 3000, 1, 10));
    }
}
