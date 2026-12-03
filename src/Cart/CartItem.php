<?php

declare(strict_types=1);

namespace App\Cart;

use App\Shared\Guard;
use App\Shared\InvalidArgument;

final readonly class CartItem
{
    public const int MAX_QUANTITY = 999;

    public function __construct(
        public string $productId,
        public string $variationId,
        public int $quantity,
    ) {
        Guard::identifier($productId, 'productId');
        Guard::identifier($variationId, 'variationId');
        self::validQuantity($quantity);
    }

    public static function validQuantity(int $quantity): int
    {
        Guard::positive($quantity, 'quantity');

        if ($quantity > self::MAX_QUANTITY) {
            throw new InvalidArgument('quantity must be at most ' . self::MAX_QUANTITY . ", got {$quantity}.");
        }

        return $quantity;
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
        // Both operands are at most MAX_QUANTITY, so the sum cannot overflow.
        return $this->withQuantity($this->quantity + self::validQuantity($quantity));
    }

    public function withVariation(string $variationId): self
    {
        return new self($this->productId, $variationId, $this->quantity);
    }
}
