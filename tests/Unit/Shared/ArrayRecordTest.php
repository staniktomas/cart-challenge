<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\ArrayRecord;
use App\Shared\InvalidArgument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArrayRecord::class)]
final class ArrayRecordTest extends TestCase
{
    #[Test]
    public function itReadsTypedFields(): void
    {
        $record = new ArrayRecord([
            'code' => 'COURIER',
            'netPrice' => 499,
            'freeFrom' => null,
            'available' => true,
            'productIds' => ['TSHIRT'],
            'variations' => [['id' => 'A']],
        ], 'test');

        self::assertSame('COURIER', $record->string('code'));
        self::assertSame(499, $record->int('netPrice'));
        self::assertSame(499, $record->nullableInt('netPrice'));
        self::assertNull($record->nullableInt('freeFrom'));
        self::assertTrue($record->bool('available'));
        self::assertSame(['TSHIRT'], $record->nullableStringList('productIds'));
        self::assertNull($record->nullableStringList('freeFrom'));
        self::assertSame('A', $record->records('variations', 'variation')[0]->string('id'));
    }

    #[Test]
    public function itBuildsListOfRecords(): void
    {
        $records = ArrayRecord::listOf([['code' => 'A'], ['code' => 'B']], 'method');

        self::assertSame(['A', 'B'], array_map(static fn (ArrayRecord $r): string => $r->string('code'), $records));
    }

    #[Test]
    public function nestedRecordsReportTheirOwnContext(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Invalid variation record: "id" must be a string.');

        new ArrayRecord(['variations' => [[]]], 'product')->records('variations', 'variation')[0]->string('id');
    }

    /** @return iterable<string, array{string, array<string, mixed>, string}> */
    public static function invalidFields(): iterable
    {
        yield 'missing string' => ['string', [], 'Invalid test record: "field" must be a string.'];
        yield 'int as string' => ['string', ['field' => 1], 'Invalid test record: "field" must be a string.'];
        yield 'string as int' => ['int', ['field' => '1'], 'Invalid test record: "field" must be an integer.'];
        yield 'string as nullable int' => ['nullableInt', ['field' => '1'], 'Invalid test record: "field" must be an integer or null.'];
        yield 'int as bool' => ['bool', ['field' => 1], 'Invalid test record: "field" must be a boolean.'];
        yield 'string as records' => ['records', ['field' => 'x'], 'Invalid test record: "field" must be a list of records.'];
        yield 'scalar inside records' => ['records', ['field' => ['x']], 'Invalid test record: "field" must be a list of records.'];
        yield 'map as records' => ['records', ['field' => ['a' => []]], 'Invalid test record: "field" must be a list of records.'];
        yield 'string as list' => ['nullableStringList', ['field' => 'x'], 'Invalid test record: "field" must be a non-empty list of strings or null.'];
        yield 'empty list' => ['nullableStringList', ['field' => []], 'Invalid test record: "field" must be a non-empty list of strings or null.'];
        yield 'int inside list' => ['nullableStringList', ['field' => [1]], 'Invalid test record: "field" must be a non-empty list of strings or null.'];
    }

    /** @param array<string, mixed> $data */
    #[Test]
    #[DataProvider('invalidFields')]
    public function itRejectsInvalidFields(string $method, array $data, string $message): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage($message);

        new ArrayRecord($data, 'test')->{$method}('field', 'item');
    }

    #[Test]
    public function listOfRejectsNonRecords(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Invalid method configuration: expected a list of records.');

        ArrayRecord::listOf([1], 'method');
    }
}
