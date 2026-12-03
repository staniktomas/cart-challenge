<?php

declare(strict_types=1);

namespace App\Cart;

use App\Shared\Guard;
use App\Shared\InvalidArgument;

final readonly class CartItem
{
    public function __construct(
        public string $productId,
        public string $variationId,
        public int $quantity,
    ) {
        Guard::notBlank($productId, 'productId');
        Guard::notBlank($variationId, 'variationId');
        Guard::positive($quantity, 'quantity');
    }

    public function matches(string $productId, string $variationId): bool
    {
        return $this->productId === $productId && $this->variationId === $variationId;
    }

    public function withQuantity(int $quantity): self
    {
        return new self($this->productId, $this->variationId, $quantity);
    }

    public function addQuantity(int $quantity): self
    {
        Guard::positive($quantity, 'quantity');

        if ($this->quantity > PHP_INT_MAX - $quantity) {
            throw new InvalidArgument('Quantity overflow.');
        }

        return $this->withQuantity($this->quantity + $quantity);
    }

    public function withVariation(string $variationId): self
    {
        return new self($this->productId, $variationId, $this->quantity);
    }
}
