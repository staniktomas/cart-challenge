<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\DomainError;
use App\Shared\Guard;
use App\Shared\InvalidArgument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Guard::class)]
final class GuardTest extends TestCase
{
    #[Test]
    public function itAcceptsNonBlankIdentifiers(): void
    {
        self::assertSame('TSHIRT', Guard::identifier('TSHIRT', 'productId'));
    }

    #[Test]
    #[DataProvider('blankValues')]
    public function itRejectsBlankIdentifiers(string $value): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('productId must be a non-empty string.');

        Guard::identifier($value, 'productId');
    }

    /** @return iterable<string, array{string}> */
    public static function blankValues(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => ["  \t"];
    }

    #[Test]
    #[DataProvider('paddedValues')]
    public function itRejectsIdentifiersWithSurroundingWhitespace(string $value): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('productId must not have leading or trailing whitespace.');

        Guard::identifier($value, 'productId');
    }

    /** @return iterable<string, array{string}> */
    public static function paddedValues(): iterable
    {
        yield 'leading space' => [' TSHIRT'];
        yield 'trailing newline' => ["TSHIRT\n"];
    }

    #[Test]
    public function innerWhitespaceIsAllowed(): void
    {
        self::assertSame('GIFT CARD', Guard::identifier('GIFT CARD', 'productId'));
    }

    #[Test]
    public function itAcceptsPositiveIntegers(): void
    {
        self::assertSame(1, Guard::positive(1, 'quantity'));
    }

    #[Test]
    #[DataProvider('nonPositiveValues')]
    public function itRejectsNonPositiveIntegers(int $value): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage("quantity must be a positive integer, got {$value}.");

        Guard::positive($value, 'quantity');
    }

    /** @return iterable<string, array{int}> */
    public static function nonPositiveValues(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    #[Test]
    public function itIndexesItemsByUniqueKey(): void
    {
        $index = Guard::uniqueIndex(['a' => 'x', 'b' => 'yy'], strlen(...), 'Duplicate length "{key}".');

        self::assertSame([1 => 'x', 2 => 'yy'], $index);
    }

    #[Test]
    public function itRejectsDuplicateKeys(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Duplicate length "1".');

        Guard::uniqueIndex(['x', 'y'], strlen(...), 'Duplicate length "{key}".');
    }

    #[Test]
    public function validationErrorsAreDomainErrors(): void
    {
        self::assertInstanceOf(DomainError::class, new InvalidArgument('x'));
    }
}
