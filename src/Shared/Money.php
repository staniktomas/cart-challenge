<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Non-negative EUR amount in cents.
 */
final readonly class Money
{
    public const string CURRENCY = 'EUR';

    private function __construct(public int $cents)
    {
        if ($cents < 0) {
            throw new InvalidArgument("Money amount cannot be negative, got {$cents}.");
        }
    }

    public static function cents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        if ($this->cents > PHP_INT_MAX - $other->cents) {
            throw self::overflow();
        }

        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int $factor): self
    {
        if ($factor < 0) {
            throw new InvalidArgument("Money factor cannot be negative, got {$factor}.");
        }

        if ($factor > 0 && $this->cents > intdiv(PHP_INT_MAX, $factor)) {
            throw self::overflow();
        }

        return new self($this->cents * $factor);
    }

    /**
     * Percentage of the amount, rounded half-up to the nearest cent.
     */
    public function percentage(int $percent): self
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgument("Percentage must be between 0 and 100, got {$percent}.");
        }

        if ($percent > 0 && $this->cents > intdiv(PHP_INT_MAX - 50, $percent)) {
            throw self::overflow();
        }

        return new self(intdiv($this->cents * $percent + 50, 100));
    }

    public function min(self $other): self
    {
        return $this->cents <= $other->cents ? $this : $other;
    }

    public function isGreaterThanOrEqual(self $other): bool
    {
        return $this->cents >= $other->cents;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    private static function overflow(): InvalidArgument
    {
        return new InvalidArgument('Money amount overflow.');
    }
}
