<?php

declare(strict_types=1);

namespace App\Cart;

use App\Catalog\ProductRepository;
use App\Checkout\PaymentMethod;
use App\Checkout\PaymentMethodRepository;
use App\Checkout\ShippingMethod;
use App\Checkout\ShippingMethodRepository;
use App\Pricing\PriceBreakdown;
use App\Pricing\PriceCalculator;
use App\Pricing\Promotion\Promotion;
use App\Pricing\Promotion\PromotionRepository;
use App\Shared\DomainError;
use App\Shared\Guard;

/**
 * Owns the cart state. Every operation validates its input first and leaves the cart
 * unchanged when it fails; pricing is delegated to the PriceCalculator.
 */
final class ShoppingCart
{
    /** @var list<CartItem> */
    private array $items = [];
    private ?ShippingMethod $shippingMethod = null;
    private ?PaymentMethod $paymentMethod = null;
    private ?Promotion $promotion = null;

    public function __construct(
        private readonly ProductRepository $products,
        private readonly ShippingMethodRepository $shippingMethods,
        private readonly PaymentMethodRepository $paymentMethods,
        private readonly PromotionRepository $promotions,
        private readonly PriceCalculator $calculator,
    ) {
    }

    /**
     * Adds a variation to the cart; adding a variation that is already in the cart increases its quantity.
     */
    public function addItem(string $productId, string $variationId, int $quantity): void
    {
        $item = new CartItem($productId, $variationId, $quantity);
        $this->products->getVariation($productId, $variationId);

        $index = $this->indexOf($productId, $variationId);
        if ($index === null) {
            $this->items[] = $item;
        } else {
            $this->items[$index] = $this->items[$index]->addQuantity($quantity);
        }
    }

    public function removeItem(string $productId, string $variationId): void
    {
        unset($this->items[$this->requireIndexOf($productId, $variationId)]);
        $this->items = array_values($this->items);
    }

    /**
     * Sets a new quantity (1 to CartItem::MAX_QUANTITY); use removeItem() to remove an item.
     */
    public function updateQuantity(string $productId, string $variationId, int $quantity): void
    {
        CartItem::validQuantity($quantity);

        $index = $this->requireIndexOf($productId, $variationId);
        $this->items[$index] = $this->items[$index]->withQuantity($quantity);
    }

    /**
     * Swaps the variation of an item in place; if the new variation is already in the cart, both lines are merged.
     */
    public function changeVariation(string $productId, string $fromVariationId, string $toVariationId): void
    {
        $index = $this->requireIndexOf($productId, $fromVariationId);
        Guard::identifier($toVariationId, 'variationId');
        if ($fromVariationId === $toVariationId) {
            return;
        }

        $this->products->getVariation($productId, $toVariationId);

        $changed = $this->items[$index]->withVariation($toVariationId);
        $existing = $this->indexOf($productId, $toVariationId);
        if ($existing !== null) {
            $changed = $changed->addQuantity($this->items[$existing]->quantity);
            unset($this->items[$existing]);
        }
        $this->items[$index] = $changed;
        $this->items = array_values($this->items);
    }

    public function setShippingMethod(string $code): void
    {
        $this->shippingMethod = $this->shippingMethods->get(Guard::identifier($code, 'shippingMethod'));
    }

    public function setPaymentMethod(string $code): void
    {
        $this->paymentMethod = $this->paymentMethods->get(Guard::identifier($code, 'paymentMethod'));
    }

    /**
     * Replaces the active promotion. The promotion must be eligible for the current cart,
     * otherwise the previous promotion stays active and the error is rethrown.
     */
    public function applyPromotion(string $code): void
    {
        $previous = $this->promotion;
        $this->promotion = $this->promotions->get(Guard::identifier($code, 'promotionCode'));

        try {
            $this->calculate();
        } catch (DomainError $error) {
            $this->promotion = $previous;

            throw $error;
        }
    }

    public function removePromotion(): void
    {
        $this->promotion = null;
    }

    public function calculate(): PriceBreakdown
    {
        return $this->calculator->calculate($this->items, $this->shippingMethod, $this->paymentMethod, $this->promotion);
    }

    /** @return list<CartItem> */
    public function items(): array
    {
        return $this->items;
    }

    public function shippingMethod(): ?ShippingMethod
    {
        return $this->shippingMethod;
    }

    public function paymentMethod(): ?PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function promotion(): ?Promotion
    {
        return $this->promotion;
    }

    private function indexOf(string $productId, string $variationId): ?int
    {
        foreach ($this->items as $index => $item) {
            if ($item->matches($productId, $variationId)) {
                return $index;
            }
        }

        return null;
    }

    private function requireIndexOf(string $productId, string $variationId): int
    {
        Guard::identifier($productId, 'productId');
        Guard::identifier($variationId, 'variationId');

        return $this->indexOf($productId, $variationId) ?? throw CartException::itemNotFound($productId, $variationId);
    }
}
