<?php

declare(strict_types=1);

namespace App\Checkout;

use App\Shared\ArrayRecord;
use App\Shared\Guard;
use App\Shared\Money;
use App\Shared\VatRate;

final readonly class InMemoryShippingMethodRepository implements ShippingMethodRepository
{
    /** @var array<string, ShippingMethod> */
    private array $methods;

    public function __construct(ShippingMethod ...$methods)
    {
        $this->methods = Guard::uniqueIndex(
            $methods,
            static fn (ShippingMethod $method): string => $method->code,
            'Duplicate shipping method "{key}".',
        );
    }

    /** @param array<mixed> $config */
    public static function fromArray(array $config): self
    {
        return new self(...array_map(
            static function (ArrayRecord $method): ShippingMethod {
                $freeFrom = $method->nullableInt('freeFrom');

                return new ShippingMethod(
                    $method->string('code'),
                    Money::cents($method->int('netPrice')),
                    new VatRate($method->int('vatRate')),
                    $freeFrom === null ? null : Money::cents($freeFrom),
                );
            },
            ArrayRecord::listOf($config, 'shipping method'),
        ));
    }

    public function get(string $code): ShippingMethod
    {
        return $this->methods[$code] ?? throw CheckoutOptionNotFound::shippingMethod($code);
    }
}
