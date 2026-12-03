<?php

declare(strict_types=1);

namespace App\Tests\Unit\Checkout;

use App\Checkout\PaymentMethod;
use App\Shared\InvalidArgument;
use App\Shared\Money;
use App\Shared\VatRate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PaymentMethod::class)]
final class PaymentMethodTest extends TestCase
{
    #[Test]
    public function itExposesItsConfiguration(): void
    {
        $method = new PaymentMethod('CASH_ON_DELIVERY', Money::cents(250), new VatRate(20));

        self::assertSame('CASH_ON_DELIVERY', $method->code);
        self::assertSame(250, $method->netPrice->cents);
        self::assertSame(20, $method->vatRate->percent);
    }

    #[Test]
    public function itRejectsBlankCode(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('paymentMethod must be a non-empty string.');

        new PaymentMethod(' ', Money::zero(), new VatRate(20));
    }
}
