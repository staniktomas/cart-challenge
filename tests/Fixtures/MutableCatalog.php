<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Catalog\CatalogException;
use App\Catalog\InMemoryProductRepository;
use App\Catalog\Product;
use App\Catalog\ProductRepository;
use App\Catalog\ProductVariation;

/**
 * The products.json catalog, with variations that can sell out while a cart is in use.
 */
final class MutableCatalog implements ProductRepository
{
    private readonly InMemoryProductRepository $catalog;

    /** @var array<string, true> */
    private array $soldOut = [];

    public function __construct()
    {
        $this->catalog = Fixtures::products();
    }

    public function sellOut(string $variationId): void
    {
        $this->soldOut[$variationId] = true;
    }

    public function getProduct(string $productId): Product
    {
        return $this->catalog->getProduct($productId);
    }

    public function getVariation(string $productId, string $variationId): ProductVariation
    {
        $variation = $this->catalog->getVariation($productId, $variationId);

        if (isset($this->soldOut[$variationId])) {
            throw CatalogException::variationUnavailable($productId, $variationId);
        }

        return $variation;
    }
}
