<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Promotion;

use App\Pricing\Promotion\InMemoryPromotionRepository;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Shared\DomainError;
use App\Shared\InvalidArgument;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryPromotionRepository::class)]
#[CoversClass(PromotionException::class)]
final class InMemoryPromotionRepositoryTest extends TestCase
{
    #[Test]
    public function itLoadsConfiguredPromotions(): void
    {
        $repository = Fixtures::promotions();

        $save10 = $repository->get('SAVE10');
        self::assertSame('percentage', $save10->type);
        self::assertSame(10, $save10->value);
        self::assertNull($save10->productIds);

        self::assertSame(['TSHIRT'], $repository->get('TSHIRT20')->productIds);
        self::assertSame(500, $repository->get('BOOK500')->value);
    }

    #[Test]
    public function itRejectsUnknownCodes(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "save10" does not exist.');

        Fixtures::promotions()->get('save10');
    }

    #[Test]
    public function promotionErrorsAreDomainErrors(): void
    {
        self::assertInstanceOf(DomainError::class, PromotionException::notFound('X'));
    }

    #[Test]
    public function itRejectsDuplicateCodes(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Duplicate promotion "SAVE10".');

        $promotion = new Promotion('SAVE10', 'percentage', 10, null);
        new InMemoryPromotionRepository($promotion, $promotion);
    }

    /** @return iterable<string, array{array<mixed>, string}> */
    public static function invalidConfigurations(): iterable
    {
        $book500 = ['code' => 'BOOK500', 'type' => 'product_fixed', 'value' => 500, 'productIds' => ['BOOK']];

        yield 'zero value' => [[[...$book500, 'value' => 0]], 'promotionValue must be a positive integer, got 0.'];
        yield 'value as string' => [[[...$book500, 'value' => '500']], 'Invalid promotion record: "value" must be an integer.'];
        yield 'empty product ids' => [[[...$book500, 'productIds' => []]], 'Invalid promotion record: "productIds" must be a non-empty list of strings or null.'];
        yield 'non-string product ids' => [[[...$book500, 'productIds' => [42]]], 'Invalid promotion record: "productIds" must be a non-empty list of strings or null.'];
        yield 'missing type' => [[['code' => 'X', 'value' => 1, 'productIds' => null]], 'Invalid promotion record: "type" must be a string.'];
        yield 'percentage above hundred' => [[['code' => 'SAVE150', 'type' => 'percentage', 'value' => 150, 'productIds' => null]], 'Promotion "SAVE150" percentage must be between 1 and 100, got 150.'];
        yield 'product percentage above hundred' => [[['code' => 'TSHIRT101', 'type' => 'product_percentage', 'value' => 101, 'productIds' => ['TSHIRT']]], 'Promotion "TSHIRT101" percentage must be between 1 and 100, got 101.'];
    }

    #[Test]
    public function itRejectsPromotionTypesWithoutAStrategyWhenLoading(): void
    {
        $this->expectException(PromotionException::class);
        $this->expectExceptionMessage('Promotion "BOGO" has unsupported type "buy_one_get_one".');

        InMemoryPromotionRepository::fromArray(
            [['code' => 'BOGO', 'type' => 'buy_one_get_one', 'value' => 1, 'productIds' => null]],
            Fixtures::promotionStrategies(),
        );
    }

    /** @param array<mixed> $config */
    #[Test]
    #[DataProvider('invalidConfigurations')]
    public function itRejectsInvalidConfiguration(array $config, string $message): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage($message);

        InMemoryPromotionRepository::fromArray($config, Fixtures::promotionStrategies());
    }
}
