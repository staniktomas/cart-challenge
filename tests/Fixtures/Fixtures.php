<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Catalog\InMemoryProductRepository;
use App\Checkout\InMemoryPaymentMethodRepository;
use App\Checkout\InMemoryShippingMethodRepository;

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
}
