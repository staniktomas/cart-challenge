<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Base type of every error raised by the cart domain.
 */
abstract class DomainError extends \DomainException
{
}
