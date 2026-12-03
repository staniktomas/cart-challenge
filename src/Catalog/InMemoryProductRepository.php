<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\ArrayRecord;
use App\Shared\Guard;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;

final class InMemoryProductRepository implements ProductRepository
{
    /** @var array<string, Product> */
    private array $products;

    /** @var array<string, string> variation ID => owning product ID */
    private array $variationOwners = [];

    public function __construct(Product ...$products)
    {
        $this->products = Guard::uniqueIndex(
            $products,
            static fn (Product $product): string => $product->id,
            'Duplicate product "{key}" in catalog.',
        );

        foreach ($products as $product) {
            foreach ($product->variations() as $variation) {
                $owner = $this->variationOwners[$variation->id] ?? null;
                if ($owner !== null) {
                    throw new InvalidArgument(
                        "Variation \"{$variation->id}\" is used by products \"{$owner}\" and \"{$product->id}\".",
                    );
                }
                $this->variationOwners[$variation->id] = $product->id;
            }
        }
    }

    /** @param array<mixed> $catalog Records shaped like products.json */
    public static function fromArray(array $catalog): self
    {
        $record = new ArrayRecord($catalog, 'catalog');

        $currency = $record->string('currency');
        if ($currency !== Money::CURRENCY) {
            throw new InvalidArgument('Catalog currency must be "' . Money::CURRENCY . "\", got \"{$currency}\".");
        }

        $products = array_map(
            static fn (ArrayRecord $product): Product => new Product(
                $product->string('id'),
                $product->string('name'),
                new VatRate($product->int('vatRate')),
                ...array_map(
                    static fn (ArrayRecord $variation): ProductVariation => new ProductVariation(
                        $variation->string('id'),
                        Money::cents($variation->int('price')),
                        $variation->bool('available'),
                    ),
                    $product->records('variations', 'variation'),
                ),
            ),
            $record->records('products', 'product'),
        );

        return new self(...$products);
    }

    public static function fromJsonFile(string $path): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgument("Catalog file \"{$path}\" is not readable.");
        }

        $catalog = json_decode((string) file_get_contents($path), true);
        if (!is_array($catalog)) {
            throw new InvalidArgument("Catalog file \"{$path}\" does not contain a valid JSON object.");
        }

        return self::fromArray($catalog);
    }

    public function getProduct(string $productId): Product
    {
        return $this->products[$productId] ?? throw CatalogException::productNotFound($productId);
    }

    public function getVariation(string $productId, string $variationId): ProductVariation
    {
        $variation = $this->getProduct($productId)->variation($variationId);

        if ($variation === null) {
            $owner = $this->variationOwners[$variationId] ?? null;

            throw $owner === null
                ? CatalogException::variationNotFound($productId, $variationId)
                : CatalogException::variationBelongsToOtherProduct($productId, $variationId, $owner);
        }

        if (!$variation->available) {
            throw CatalogException::variationUnavailable($productId, $variationId);
        }

        return $variation;
    }
}
