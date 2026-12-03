<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\VatBreakdown;
use App\Shared\Money;
use App\Shared\VatRate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(VatBreakdown::class)]
final class VatBreakdownTest extends TestCase
{
    #[Test]
    public function itAccumulatesVatPerRateSortedByRate(): void
    {
        $vat = new VatBreakdown()
            ->add(new VatRate(20), Money::cents(704))
            ->add(new VatRate(10), Money::cents(250))
            ->add(new VatRate(20), Money::cents(100))
            ->add(new VatRate(20), Money::cents(50));

        self::assertSame([10 => 250, 20 => 854], $vat->toArray());
        self::assertSame(1104, $vat->total()->cents);
    }

    #[Test]
    public function itIsEmptyByDefault(): void
    {
        $vat = new VatBreakdown();

        self::assertSame([], $vat->toArray());
        self::assertTrue($vat->total()->isZero());
    }

    #[Test]
    public function itIsImmutable(): void
    {
        $empty = new VatBreakdown();
        $empty->add(new VatRate(20), Money::cents(1));

        self::assertSame([], $empty->toArray());
    }
}
