<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\DomainError;

final class CatalogException extends DomainError
{
    public static function productNotFound(string $productId): self
    {
        return new self("Product \"{$productId}\" does not exist.");
    }

    public static function variationNotFound(string $productId, string $variationId): self
    {
        return new self("Variation \"{$variationId}\" does not exist for product \"{$productId}\".");
    }

    public static function variationBelongsToOtherProduct(string $productId, string $variationId, string $ownerId): self
    {
        return new self("Variation \"{$variationId}\" belongs to product \"{$ownerId}\", not \"{$productId}\".");
    }

    public static function variationUnavailable(string $productId, string $variationId): self
    {
        return new self("Variation \"{$variationId}\" of product \"{$productId}\" is not available.");
    }
}
