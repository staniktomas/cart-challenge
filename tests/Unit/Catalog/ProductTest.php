<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog;

use App\Catalog\Product;
use App\Catalog\ProductVariation;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Product::class)]
#[CoversClass(ProductVariation::class)]
final class ProductTest extends TestCase
{
    #[Test]
    public function itExposesItsVariations(): void
    {
        $black = new ProductVariation('TSHIRT-BLACK-M', Money::cents(1999), true);
        $red = new ProductVariation('TSHIRT-RED-XL', Money::cents(2199), false);

        $product = new Product('TSHIRT', 'Developer T-Shirt', new VatRate(20), $black, $red);

        self::assertSame('TSHIRT', $product->id);
        self::assertSame('Developer T-Shirt', $product->name);
        self::assertSame(20, $product->vatRate->percent);
        self::assertSame($black, $product->variation('TSHIRT-BLACK-M'));
        self::assertNull($product->variation('tshirt-black-m'));
        self::assertSame([$black, $red], $product->variations());
        self::assertSame(1999, $black->price->cents);
        self::assertFalse($red->available);
    }

    #[Test]
    public function aZeroPriceVariationIsAllowed(): void
    {
        self::assertTrue(new ProductVariation('GIFT', Money::zero(), true)->price->isZero());
    }

    #[Test]
    public function itRejectsDuplicateVariations(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Product "TSHIRT" has duplicate variation "TSHIRT-BLACK-M".');

        new Product(
            'TSHIRT',
            'Developer T-Shirt',
            new VatRate(20),
            new ProductVariation('TSHIRT-BLACK-M', Money::cents(1999), true),
            new ProductVariation('TSHIRT-BLACK-M', Money::cents(2099), true),
        );
    }

    #[Test]
    public function itRejectsBlankProductId(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('productId must be a non-empty string.');

        new Product(' ', 'Nameless', new VatRate(20));
    }

    #[Test]
    public function itRejectsBlankVariationId(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('variationId must be a non-empty string.');

        new ProductVariation('', Money::cents(100), true);
    }
}
