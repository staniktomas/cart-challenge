<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Shared\Money;

final readonly class LineBreakdown
{
    public Money $netSubtotal;
    public Money $discountedNetSubtotal;
    public Money $vat;
    public Money $grossSubtotal;

    public function __construct(public PricedLine $line, public Money $discount)
    {
        $this->netSubtotal = $line->netSubtotal();
        $this->discountedNetSubtotal = $this->netSubtotal->subtract($discount);
        $this->vat = $line->vatRate->vatOn($this->discountedNetSubtotal);
        $this->grossSubtotal = $this->discountedNetSubtotal->add($this->vat);
    }

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'productId' => $this->line->productId,
            'variationId' => $this->line->variationId,
            'quantity' => $this->line->quantity,
            'unitNetPrice' => $this->line->unitNetPrice->cents,
            'netSubtotal' => $this->netSubtotal->cents,
            'discount' => $this->discount->cents,
            'discountedNetSubtotal' => $this->discountedNetSubtotal->cents,
            'vatRate' => $this->line->vatRate->percent,
            'vat' => $this->vat->cents,
            'grossSubtotal' => $this->grossSubtotal->cents,
        ];
    }
}
