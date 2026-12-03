<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\DomainError;

final class PromotionException extends DomainError
{
    public static function notFound(string $code): self
    {
        return new self("Promotion \"{$code}\" does not exist.");
    }

    public static function notApplicable(Promotion $promotion): self
    {
        return new self("Promotion \"{$promotion->code}\" does not apply to any product in the cart.");
    }

    public static function unsupportedType(Promotion $promotion): self
    {
        return new self("Promotion \"{$promotion->code}\" has unsupported type \"{$promotion->type}\".");
    }
}
