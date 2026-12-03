<?php

declare(strict_types=1);

namespace App\Catalog;

interface ProductRepository
{
    /**
     * @throws CatalogException when the product does not exist
     */
    public function getProduct(string $productId): Product;

    /**
     * Returns a variation that exists, belongs to the product and is available.
     *
     * @throws CatalogException otherwise
     */
    public function getVariation(string $productId, string $variationId): ProductVariation;
}
