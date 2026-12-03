<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\Guard;
use App\Shared\VatRate;

final readonly class Product
{
    /** @var array<string, ProductVariation> */
    private array $variations;

    public function __construct(
        public string $id,
        public string $name,
        public VatRate $vatRate,
        ProductVariation ...$variations,
    ) {
        Guard::identifier($id, 'productId');

        $this->variations = Guard::uniqueIndex(
            $variations,
            static fn (ProductVariation $variation): string => $variation->id,
            "Product \"{$id}\" has duplicate variation \"{key}\".",
        );
    }

    public function variation(string $variationId): ?ProductVariation
    {
        return $this->variations[$variationId] ?? null;
    }

    /** @return list<ProductVariation> */
    public function variations(): array
    {
        return array_values($this->variations);
    }
}
