<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\Guard;
use App\Shared\InvalidArgument;

final readonly class Promotion
{
    /**
     * @param int $value Percentage or amount in cents, interpreted by the strategy supporting the type
     * @param non-empty-list<string>|null $productIds Targeted products; null = all products
     */
    public function __construct(
        public string $code,
        public string $type,
        public int $value,
        public ?array $productIds,
    ) {
        Guard::identifier($code, 'promotionCode');
        Guard::identifier($type, 'promotionType');
        Guard::positive($value, 'promotionValue');

        if ($productIds === []) {
            throw new InvalidArgument("Promotion \"{$code}\" must target at least one product, or null for all products.");
        }
        foreach ($productIds ?? [] as $productId) {
            Guard::identifier($productId, 'productId');
        }
    }

    public function appliesToProduct(string $productId): bool
    {
        return $this->productIds === null || in_array($productId, $this->productIds, true);
    }
}
