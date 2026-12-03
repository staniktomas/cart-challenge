<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog;

use App\Catalog\CatalogException;
use App\Catalog\InMemoryProductRepository;
use App\Catalog\Product;
use App\Catalog\ProductVariation;
use App\Shared\DomainError;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryProductRepository::class)]
#[CoversClass(CatalogException::class)]
final class InMemoryProductRepositoryTest extends TestCase
{
    private InMemoryProductRepository $repository;

    protected function setUp(): void
    {
        $this->repository = InMemoryProductRepository::fromJsonFile(Fixtures::PRODUCTS_JSON);
    }

    #[Test]
    public function itLoadsProductsFromTheJsonFixture(): void
    {
        $product = $this->repository->getProduct('TSHIRT');

        self::assertSame('Developer T-Shirt', $product->name);
        self::assertSame(20, $product->vatRate->percent);
        self::assertCount(4, $product->variations());
        self::assertSame(10, $this->repository->getProduct('BOOK')->vatRate->percent);
    }

    #[Test]
    public function itReturnsAnAvailableVariationOfTheProduct(): void
    {
        $variation = $this->repository->getVariation('TSHIRT', 'TSHIRT-BLACK-XL');

        self::assertSame('TSHIRT-BLACK-XL', $variation->id);
        self::assertSame(2199, $variation->price->cents);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function invalidSelections(): iterable
    {
        yield 'unknown product' => ['SOCKS', 'SOCKS-M', 'Product "SOCKS" does not exist.'];
        yield 'unknown product with known variation' => ['SOCKS', 'TSHIRT-BLACK-M', 'Product "SOCKS" does not exist.'];
        yield 'product id is case-sensitive' => ['tshirt', 'TSHIRT-BLACK-XL', 'Product "tshirt" does not exist.'];
        yield 'unknown variation' => ['TSHIRT', 'TSHIRT-GREEN-S', 'Variation "TSHIRT-GREEN-S" does not exist for product "TSHIRT".'];
        yield 'variation id is case-sensitive' => ['TSHIRT', 'tshirt-black-xl', 'Variation "tshirt-black-xl" does not exist for product "TSHIRT".'];
        yield 'variation of another product' => ['BOOK', 'TSHIRT-BLACK-M', 'Variation "TSHIRT-BLACK-M" belongs to product "TSHIRT", not "BOOK".'];
        yield 'unavailable variation' => ['TSHIRT', 'TSHIRT-RED-XL', 'Variation "TSHIRT-RED-XL" of product "TSHIRT" is not available.'];
    }

    #[Test]
    #[DataProvider('invalidSelections')]
    public function itRejectsInvalidSelections(string $productId, string $variationId, string $message): void
    {
        $this->expectException(CatalogException::class);
        $this->expectExceptionMessage($message);

        $this->repository->getVariation($productId, $variationId);
    }

    #[Test]
    public function catalogErrorsAreDomainErrors(): void
    {
        self::assertInstanceOf(DomainError::class, CatalogException::productNotFound('X'));
    }

    #[Test]
    public function itAcceptsProductObjectsDirectly(): void
    {
        $repository = new InMemoryProductRepository(
            new Product('GIFT', 'Gift', new VatRate(0), new ProductVariation('GIFT-CARD', Money::zero(), true)),
        );

        self::assertTrue($repository->getVariation('GIFT', 'GIFT-CARD')->price->isZero());
    }

    #[Test]
    public function itRejectsDuplicateProducts(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Duplicate product "BOOK" in catalog.');

        new InMemoryProductRepository(
            new Product('BOOK', 'Book', new VatRate(10)),
            new Product('BOOK', 'Other book', new VatRate(10)),
        );
    }

    #[Test]
    public function itRejectsVariationSharedByTwoProducts(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Variation "SHARED" is used by products "A" and "B".');

        new InMemoryProductRepository(
            new Product('A', 'A', new VatRate(10), new ProductVariation('SHARED', Money::cents(1), true)),
            new Product('B', 'B', new VatRate(10), new ProductVariation('SHARED', Money::cents(1), true)),
        );
    }

    /** @return iterable<string, array{array<mixed>, string}> */
    public static function invalidCatalogs(): iterable
    {
        $variation = ['id' => 'V', 'price' => 100, 'available' => true];
        $product = ['id' => 'P', 'name' => 'Product', 'vatRate' => 20, 'variations' => [$variation]];

        $catalog = static fn (array $product): array => ['currency' => 'EUR', 'products' => [$product]];

        yield 'missing currency' => [['products' => [$product]], 'Invalid catalog record: "currency" must be a string.'];
        yield 'other currency' => [['currency' => 'USD', 'products' => [$product]], 'Catalog currency must be "EUR", got "USD".'];
        yield 'currency is case-sensitive' => [['currency' => 'eur', 'products' => [$product]], 'Catalog currency must be "EUR", got "eur".'];
        yield 'missing products' => [['currency' => 'EUR'], 'Invalid catalog record: "products" must be a list of records.'];
        yield 'missing product name' => [$catalog([...$product, 'name' => null]), 'Invalid product record: "name" must be a string.'];
        yield 'negative price' => [$catalog([...$product, 'variations' => [[...$variation, 'price' => -1]]]), 'Money amount cannot be negative, got -1.'];
        yield 'float price' => [$catalog([...$product, 'variations' => [[...$variation, 'price' => 19.99]]]), 'Invalid variation record: "price" must be an integer.'];
        yield 'padded product id' => [$catalog([...$product, 'id' => 'P ']), 'productId must not have leading or trailing whitespace.'];
        yield 'invalid vat rate' => [$catalog([...$product, 'vatRate' => 120]), 'VAT rate must be between 0 and 100, got 120.'];
        yield 'availability not boolean' => [$catalog([...$product, 'variations' => [[...$variation, 'available' => 'yes']]]), 'Invalid variation record: "available" must be a boolean.'];
    }

    #[Test]
    public function numericStringIdentifiersWork(): void
    {
        $repository = InMemoryProductRepository::fromArray(['currency' => 'EUR', 'products' => [
            ['id' => '100', 'name' => 'A', 'vatRate' => 20, 'variations' => [['id' => '200', 'price' => 1, 'available' => true]]],
            ['id' => '101', 'name' => 'B', 'vatRate' => 20, 'variations' => [['id' => '201', 'price' => 2, 'available' => true]]],
        ]]);

        self::assertSame('200', $repository->getVariation('100', '200')->id);
        self::assertSame('100', $repository->getProduct('100')->id);

        $this->expectException(CatalogException::class);
        $this->expectExceptionMessage('Variation "201" belongs to product "101", not "100".');

        $repository->getVariation('100', '201');
    }

    /** @param array<mixed> $catalog */
    #[Test]
    #[DataProvider('invalidCatalogs')]
    public function itRejectsInvalidCatalogRecords(array $catalog, string $message): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage($message);

        InMemoryProductRepository::fromArray($catalog);
    }

    #[Test]
    public function itRejectsMissingJsonFile(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Catalog file "/nonexistent/products.json" is not readable.');

        InMemoryProductRepository::fromJsonFile('/nonexistent/products.json');
    }

    #[Test]
    #[DataProvider('malformedJson')]
    public function itRejectsMalformedJson(string $json): void
    {
        $path = tempnam(sys_get_temp_dir(), 'catalog');
        file_put_contents($path, $json);

        try {
            $this->expectException(InvalidArgument::class);
            $this->expectExceptionMessageMatches('/^Catalog file ".+" does not contain a valid JSON object\.$/');

            InMemoryProductRepository::fromJsonFile($path);
        } finally {
            unlink($path);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function malformedJson(): iterable
    {
        yield 'syntax error' => ['{"products": ['];
        yield 'not an object' => ['"products"'];
    }
}
