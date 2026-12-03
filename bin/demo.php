<?php

declare(strict_types=1);

/**
 * Runs the illustrative usage flow from the assignment and prints the price breakdown as JSON.
 *
 * Usage: php bin/demo.php
 */

use App\Cart\ShoppingCart;
use App\Catalog\InMemoryProductRepository;
use App\Checkout\InMemoryPaymentMethodRepository;
use App\Checkout\InMemoryShippingMethodRepository;
use App\Pricing\PriceCalculator;
use App\Pricing\Promotion\InMemoryPromotionRepository;
use App\Pricing\Promotion\OrderPercentagePromotionStrategy;
use App\Pricing\Promotion\ProductFixedPromotionStrategy;
use App\Pricing\Promotion\ProductPercentagePromotionStrategy;
use App\Pricing\Promotion\PromotionStrategyResolver;

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);

$products = InMemoryProductRepository::fromJsonFile("{$root}/products.json");
$strategies = new PromotionStrategyResolver([
    new OrderPercentagePromotionStrategy(),
    new ProductPercentagePromotionStrategy(),
    new ProductFixedPromotionStrategy(),
]);

$cart = new ShoppingCart(
    $products,
    InMemoryShippingMethodRepository::fromArray(require "{$root}/config/shipping_methods.php"),
    InMemoryPaymentMethodRepository::fromArray(require "{$root}/config/payment_methods.php"),
    InMemoryPromotionRepository::fromArray(require "{$root}/config/promotions.php", $strategies),
    new PriceCalculator($products, $strategies),
);

$cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
$cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
$cart->setShippingMethod('COURIER');
$cart->setPaymentMethod('CASH_ON_DELIVERY');
$cart->applyPromotion('TSHIRT20');

$priceBreakdown = $cart->calculate();

echo json_encode($priceBreakdown, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
