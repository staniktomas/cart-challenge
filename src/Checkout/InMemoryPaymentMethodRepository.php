<?php

declare(strict_types=1);

namespace App\Checkout;

use App\Shared\ArrayRecord;
use App\Shared\Guard;
use App\Shared\Money;
use App\Shared\VatRate;

final readonly class InMemoryPaymentMethodRepository implements PaymentMethodRepository
{
    /** @var array<string, PaymentMethod> */
    private array $methods;

    public function __construct(PaymentMethod ...$methods)
    {
        $this->methods = Guard::uniqueIndex(
            $methods,
            static fn (PaymentMethod $method): string => $method->code,
            'Duplicate payment method "{key}".',
        );
    }

    /** @param array<mixed> $config */
    public static function fromArray(array $config): self
    {
        return new self(...array_map(
            static fn (ArrayRecord $method): PaymentMethod => new PaymentMethod(
                $method->string('code'),
                Money::cents($method->int('netPrice')),
                new VatRate($method->int('vatRate')),
            ),
            ArrayRecord::listOf($config, 'payment method'),
        ));
    }

    public function get(string $code): PaymentMethod
    {
        return $this->methods[$code] ?? throw CheckoutOptionNotFound::paymentMethod($code);
    }
}
