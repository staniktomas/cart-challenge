<?php

declare(strict_types=1);

namespace App\Tests\Unit\Checkout;

use App\Checkout\CheckoutOptionNotFound;
use App\Checkout\InMemoryShippingMethodRepository;
use App\Checkout\ShippingMethod;
use App\Shared\DomainError;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryShippingMethodRepository::class)]
#[CoversClass(CheckoutOptionNotFound::class)]
final class InMemoryShippingMethodRepositoryTest extends TestCase
{
    #[Test]
    public function itLoadsConfiguredMethods(): void
    {
        $repository = Fixtures::shippingMethods();

        $courier = $repository->get('COURIER');
        self::assertSame(499, $courier->netPrice->cents);
        self::assertSame(20, $courier->vatRate->percent);
        self::assertSame(10000, $courier->freeFrom?->cents);
        self::assertNull($repository->get('EXPRESS')->freeFrom);
        self::assertSame(5000, $repository->get('PICKUP')->freeFrom?->cents);
    }

    #[Test]
    #[DataProvider('unknownCodes')]
    public function itRejectsUnknownMethods(string $code): void
    {
        $this->expectException(CheckoutOptionNotFound::class);
        $this->expectExceptionMessage("Shipping method \"{$code}\" does not exist.");

        Fixtures::shippingMethods()->get($code);
    }

    /** @return iterable<string, array{string}> */
    public static function unknownCodes(): iterable
    {
        yield 'unknown' => ['DRONE'];
        yield 'case-sensitive' => ['courier'];
        yield 'empty' => [''];
    }

    #[Test]
    public function notFoundIsADomainError(): void
    {
        self::assertInstanceOf(DomainError::class, CheckoutOptionNotFound::shippingMethod('X'));
    }

    #[Test]
    public function itRejectsDuplicateCodes(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Duplicate shipping method "COURIER".');

        $courier = new ShippingMethod('COURIER', Money::cents(499), new VatRate(20), null);
        new InMemoryShippingMethodRepository($courier, $courier);
    }

    /** @return iterable<string, array{array<mixed>, string}> */
    public static function invalidConfigurations(): iterable
    {
        $courier = ['code' => 'COURIER', 'netPrice' => 499, 'vatRate' => 20, 'freeFrom' => 10000];

        yield 'not a list' => [['COURIER' => $courier], 'Invalid shipping method configuration: expected a list of records.'];
        yield 'missing price' => [[[...$courier, 'netPrice' => null]], 'Invalid shipping method record: "netPrice" must be an integer.'];
        yield 'negative price' => [[[...$courier, 'netPrice' => -1]], 'Money amount cannot be negative, got -1.'];
        yield 'negative threshold' => [[[...$courier, 'freeFrom' => -1]], 'Money amount cannot be negative, got -1.'];
        yield 'invalid vat' => [[[...$courier, 'vatRate' => -5]], 'VAT rate must be between 0 and 100, got -5.'];
    }

    /** @param array<mixed> $config */
    #[Test]
    #[DataProvider('invalidConfigurations')]
    public function itRejectsInvalidConfiguration(array $config, string $message): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage($message);

        InMemoryShippingMethodRepository::fromArray($config);
    }
}
