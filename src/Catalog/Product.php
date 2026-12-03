<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\Guard;
use App\Shared\InvalidArgument;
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
        Guard::notBlank($id, 'productId');

        $indexed = [];
        foreach ($variations as $variation) {
            if (isset($indexed[$variation->id])) {
                throw new InvalidArgument("Product \"{$id}\" has duplicate variation \"{$variation->id}\".");
            }
            $indexed[$variation->id] = $variation;
        }
        $this->variations = $indexed;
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
