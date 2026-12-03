<?php

declare(strict_types=1);

namespace App\Tests\Acceptance;

use App\Tests\Fixtures\Fixtures;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The illustrative usage flow and expected price breakdown from the assignment, end to end
 * with the products.json fixture and the configured shipping, payment and promotion data.
 */
#[CoversNothing]
final class WorkedExampleTest extends TestCase
{
    private const string EXPECTED_JSON = <<<'JSON'
        {
          "items": [
            {
              "productId": "TSHIRT",
              "variationId": "TSHIRT-BLACK-XL",
              "quantity": 2,
              "unitNetPrice": 2199,
              "netSubtotal": 4398,
              "discount": 880,
              "discountedNetSubtotal": 3518,
              "vatRate": 20,
              "vat": 704,
              "grossSubtotal": 4222
            },
            {
              "productId": "BOOK",
              "variationId": "BOOK-PAPERBACK",
              "quantity": 1,
              "unitNetPrice": 2500,
              "netSubtotal": 2500,
              "discount": 0,
              "discountedNetSubtotal": 2500,
              "vatRate": 10,
              "vat": 250,
              "grossSubtotal": 2750
            }
          ],
          "productsNetSubtotal": 6898,
          "productDiscount": 880,
          "discountedProductsNetSubtotal": 6018,
          "shippingNet": 499,
          "paymentNet": 250,
          "netTotal": 6767,
          "vatBreakdown": {
            "10": 250,
            "20": 854
          },
          "vatTotal": 1104,
          "grossTotal": 7871
        }
        JSON;

    #[Test]
    public function theCartProducesTheExpectedPriceBreakdown(): void
    {
        $cart = Fixtures::cart();

        $cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
        $cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
        $cart->setShippingMethod('COURIER');
        $cart->setPaymentMethod('CASH_ON_DELIVERY');
        $cart->applyPromotion('TSHIRT20');

        $priceBreakdown = $cart->calculate();

        // Compare compact encodings: same keys, same order, same values, same JSON types.
        self::assertSame(
            json_encode(json_decode(self::EXPECTED_JSON, flags: JSON_THROW_ON_ERROR), JSON_THROW_ON_ERROR),
            json_encode($priceBreakdown, JSON_THROW_ON_ERROR),
        );
    }
}
