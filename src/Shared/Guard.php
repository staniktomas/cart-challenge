<?php

declare(strict_types=1);

namespace App\Shared;

final class Guard
{
    public static function identifier(string $value, string $field): string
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

    /**
     * Indexes items by key, rejecting duplicates; "{key}" in the message is replaced by the duplicate key.
     *
     * @template T
     * @param iterable<T> $items
     * @param callable(T): (int|string) $key
     * @return array<array-key, T>
     */
    public static function uniqueIndex(iterable $items, callable $key, string $duplicateMessage): array
    {
        $index = [];
        foreach ($items as $item) {
            $itemKey = $key($item);
            if (array_key_exists($itemKey, $index)) {
                throw new InvalidArgument(strtr($duplicateMessage, ['{key}' => (string) $itemKey]));
            }
            $index[$itemKey] = $item;
        }

        return $index;
    }
}
