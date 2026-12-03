<?php

declare(strict_types=1);

namespace App\Checkout;

use App\Shared\Guard;
use App\Shared\Money;
use App\Shared\VatRate;

final readonly class PaymentMethod
{
    public function __construct(
        public string $code,
        public Money $netPrice,
        public VatRate $vatRate,
    ) {
        Guard::identifier($code, 'paymentMethod');
    }
}
