<?php

declare(strict_types=1);

namespace App\Cart;

use App\Shared\DomainError;

final class CartException extends DomainError
{
    public static function itemNotFound(string $productId, string $variationId): self
    {
        return new self("Item \"{$variationId}\" of product \"{$productId}\" is not in the cart.");
    }
}
