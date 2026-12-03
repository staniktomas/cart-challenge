<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Typed, validating reader for raw configuration and catalog records.
 */
final readonly class ArrayRecord
{
    /** @param array<mixed> $data */
    public function __construct(private array $data, private string $context)
    {
    }

    /**
     * @param array<mixed> $items
     * @return list<self>
     */
    public static function listOf(array $items, string $context): array
    {
        if (!self::isListOfRecords($items)) {
            throw new InvalidArgument("Invalid {$context} configuration: expected a list of records.");
        }

        return self::wrap($items, $context);
    }

    public function string(string $key): string
    {
        $value = $this->data[$key] ?? null;

        return is_string($value) ? $value : throw $this->invalid($key, 'a string');
    }

    public function int(string $key): int
    {
        $value = $this->data[$key] ?? null;

        return is_int($value) ? $value : throw $this->invalid($key, 'an integer');
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->data[$key] ?? null;

        return $value === null || is_int($value) ? $value : throw $this->invalid($key, 'an integer or null');
    }

    public function bool(string $key): bool
    {
        $value = $this->data[$key] ?? null;

        return is_bool($value) ? $value : throw $this->invalid($key, 'a boolean');
    }

    /** @return list<self> */
    public function records(string $key, string $itemContext): array
    {
        $value = $this->data[$key] ?? null;

        if (!is_array($value) || !self::isListOfRecords($value)) {
            throw $this->invalid($key, 'a list of records');
        }

        return self::wrap($value, $itemContext);
    }

    /** @return non-empty-list<string>|null */
    public function nullableStringList(string $key): ?array
    {
        $value = $this->data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_array($value) || $value === [] || !array_is_list($value) || !self::allMatch($value, is_string(...))) {
            throw $this->invalid($key, 'a non-empty list of strings or null');
        }

        /** @var non-empty-list<string> $value */
        return $value;
    }

    /** @param array<mixed> $items */
    private static function isListOfRecords(array $items): bool
    {
        return array_is_list($items) && self::allMatch($items, is_array(...));
    }

    /** @param array<mixed> $items */
    private static function allMatch(array $items, callable $predicate): bool
    {
        return array_filter($items, static fn (mixed $item): bool => !$predicate($item)) === [];
    }

    /**
     * @param array<mixed> $items
     * @return list<self>
     */
    private static function wrap(array $items, string $context): array
    {
        return array_map(static fn (array $item): self => new self($item, $context), array_values($items));
    }

    private function invalid(string $key, string $expected): InvalidArgument
    {
        return new InvalidArgument("Invalid {$this->context} record: \"{$key}\" must be {$expected}.");
    }
}
