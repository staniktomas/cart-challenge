<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Shared\Money;

/**
 * Result of a cart calculation; all money values are EUR cents.
 */
final readonly class PriceBreakdown implements \JsonSerializable
{
    public Money $productsNetSubtotal;
    public Money $productDiscount;
    public Money $discountedProductsNetSubtotal;
    public Money $netTotal;
    public Money $vatTotal;
    public Money $grossTotal;

    /** @param list<LineBreakdown> $items */
    public function __construct(
        public array $items,
        public Money $shippingNet,
        public Money $paymentNet,
        public VatBreakdown $vatBreakdown,
    ) {
        $this->productsNetSubtotal = self::sum($items, static fn (LineBreakdown $line): Money => $line->netSubtotal);
        $this->productDiscount = self::sum($items, static fn (LineBreakdown $line): Money => $line->discount);
        $this->discountedProductsNetSubtotal = $this->productsNetSubtotal->subtract($this->productDiscount);
        $this->netTotal = $this->discountedProductsNetSubtotal->add($shippingNet)->add($paymentNet);
        $this->vatTotal = $vatBreakdown->total();
        $this->grossTotal = $this->netTotal->add($this->vatTotal);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (LineBreakdown $line): array => $line->toArray(), $this->items),
            'productsNetSubtotal' => $this->productsNetSubtotal->cents,
            'productDiscount' => $this->productDiscount->cents,
            'discountedProductsNetSubtotal' => $this->discountedProductsNetSubtotal->cents,
            'shippingNet' => $this->shippingNet->cents,
            'paymentNet' => $this->paymentNet->cents,
            'netTotal' => $this->netTotal->cents,
            'vatBreakdown' => $this->vatBreakdown->toArray(),
            'vatTotal' => $this->vatTotal->cents,
            'grossTotal' => $this->grossTotal->cents,
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        // Keep VAT rates as JSON object keys even when empty or when the only rate is 0.
        return array_replace($this->toArray(), ['vatBreakdown' => (object) $this->vatBreakdown->toArray()]);
    }

    /**
     * @param list<LineBreakdown> $items
     * @param callable(LineBreakdown): Money $amount
     */
    private static function sum(array $items, callable $amount): Money
    {
        return array_reduce($items, static fn (Money $sum, LineBreakdown $line): Money => $sum->add($amount($line)), Money::zero());
    }
}
