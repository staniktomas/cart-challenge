<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Shared\Guard;
use App\Shared\Money;

final readonly class ProductVariation
{
    public function __construct(
        public string $id,
        public Money $price,
        public bool $available,
    ) {
        Guard::identifier($id, 'variationId');
    }
}
