<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Cart\CartItem;
use App\Catalog\ProductRepository;
use App\Checkout\PaymentMethod;
use App\Checkout\ShippingMethod;
use App\Pricing\Promotion\Discount;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionException;
use App\Pricing\Promotion\PromotionStrategyResolver;
use App\Shared\Money;
use App\Shared\VatRate;

final readonly class PriceCalculator
{
    public function __construct(
        private ProductRepository $products,
        private PromotionStrategyResolver $promotionStrategies,
    ) {
    }

    /** @param list<CartItem> $items */
    public function calculate(
        array $items,
        ?ShippingMethod $shipping = null,
        ?PaymentMethod $payment = null,
        ?Promotion $promotion = null,
    ): PriceBreakdown {
        $lines = PricedLines::of(...array_map($this->priceLine(...), $items));
        $discount = $promotion === null ? Discount::none() : $this->discount($promotion, $lines);

        $vat = new VatBreakdown();
        $lineBreakdowns = [];
        foreach ($lines as $index => $line) {
            $lineBreakdown = new LineBreakdown($line, $discount->forLine($index));
            $vat = $vat->add($line->vatRate, $lineBreakdown->vat);
            $lineBreakdowns[] = $lineBreakdown;
        }

        // An empty cart has nothing to ship or pay for.
        $discountedSubtotal = $lines->netSubtotal()->subtract($discount->total());
        $shippingNet = $lines->isEmpty() || $shipping === null ? Money::zero() : $shipping->netPriceFor($discountedSubtotal);
        $paymentNet = $lines->isEmpty() || $payment === null ? Money::zero() : $payment->netPrice;

        $vat = self::addChargeVat($vat, $shippingNet, $shipping?->vatRate);
        $vat = self::addChargeVat($vat, $paymentNet, $payment?->vatRate);

        return new PriceBreakdown($lineBreakdowns, $shippingNet, $paymentNet, $vat);
    }

    private function priceLine(CartItem $item): PricedLine
    {
        $variation = $this->products->getVariation($item->productId, $item->variationId);
        $product = $this->products->getProduct($item->productId);

        return new PricedLine($item->productId, $item->variationId, $item->quantity, $variation->price, $product->vatRate);
    }

    private function discount(Promotion $promotion, PricedLines $lines): Discount
    {
        $strategy = $this->promotionStrategies->resolve($promotion);

        if (!$strategy->isEligible($promotion, $lines)) {
            throw PromotionException::notApplicable($promotion);
        }

        return $strategy->calculateDiscount($promotion, $lines);
    }

    private static function addChargeVat(VatBreakdown $vat, Money $net, ?VatRate $rate): VatBreakdown
    {
        return $rate === null || $net->isZero() ? $vat : $vat->add($rate, $rate->vatOn($net));
    }
}
