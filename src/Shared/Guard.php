<?php

declare(strict_types=1);

namespace App\Shared;

final class Guard
{
    public static function notBlank(string $value, string $field): string
    {
        if (trim($value) === '') {
            throw new InvalidArgument("{$field} must be a non-empty string.");
        }

        return $value;
    }

    public static function positive(int $value, string $field): int
    {
        if ($value <= 0) {
            throw new InvalidArgument("{$field} must be a positive integer, got {$value}.");
        }

        return $value;
    }
}
