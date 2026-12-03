<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

use App\Shared\ArrayRecord;
use App\Shared\Guard;

final readonly class InMemoryPromotionRepository implements PromotionRepository
{
    /** @var array<string, Promotion> */
    private array $promotions;

    public function __construct(Promotion ...$promotions)
    {
        $this->promotions = Guard::uniqueIndex(
            $promotions,
            static fn (Promotion $promotion): string => $promotion->code,
            'Duplicate promotion "{key}".',
        );
    }

    /** @param array<mixed> $config */
    public static function fromArray(array $config): self
    {
        return new self(...array_map(
            static fn (ArrayRecord $promotion): Promotion => new Promotion(
                $promotion->string('code'),
                $promotion->string('type'),
                $promotion->int('value'),
                $promotion->nullableStringList('productIds'),
            ),
            ArrayRecord::listOf($config, 'promotion'),
        ));
    }

    public function get(string $code): Promotion
    {
        return $this->promotions[$code] ?? throw PromotionException::notFound($code);
    }
}
