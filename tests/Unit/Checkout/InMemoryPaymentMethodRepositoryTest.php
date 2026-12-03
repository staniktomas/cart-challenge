<?php

declare(strict_types=1);

namespace App\Tests\Unit\Checkout;

use App\Checkout\CheckoutOptionNotFound;
use App\Checkout\InMemoryPaymentMethodRepository;
use App\Checkout\PaymentMethod;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryPaymentMethodRepository::class)]
#[CoversClass(CheckoutOptionNotFound::class)]
final class InMemoryPaymentMethodRepositoryTest extends TestCase
{
    /** @return iterable<string, array{string, int}> */
    public static function configuredMethods(): iterable
    {
        yield 'card' => ['CARD', 0];
        yield 'bank transfer' => ['BANK_TRANSFER', 0];
        yield 'cash on delivery' => ['CASH_ON_DELIVERY', 250];
    }

    #[Test]
    #[DataProvider('configuredMethods')]
    public function itLoadsConfiguredMethods(string $code, int $netPrice): void
    {
        $method = Fixtures::paymentMethods()->get($code);

        self::assertSame($code, $method->code);
        self::assertSame($netPrice, $method->netPrice->cents);
        self::assertSame(20, $method->vatRate->percent);
    }

    #[Test]
    public function itRejectsUnknownMethods(): void
    {
        $this->expectException(CheckoutOptionNotFound::class);
        $this->expectExceptionMessage('Payment method "card" does not exist.');

        Fixtures::paymentMethods()->get('card');
    }

    #[Test]
    public function itRejectsDuplicateCodes(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Duplicate payment method "CARD".');

        $card = new PaymentMethod('CARD', Money::zero(), new VatRate(20));
        new InMemoryPaymentMethodRepository($card, $card);
    }

    #[Test]
    public function itRejectsInvalidConfiguration(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Invalid payment method record: "code" must be a string.');

        InMemoryPaymentMethodRepository::fromArray([['netPrice' => 0, 'vatRate' => 20]]);
    }
}
